<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Billing\Package;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int $credits
 * @property bool $trial_used
 * @property string|null $plan
 * @property Carbon|null $plan_until
 * @property int $plan_credits
 * @property bool $auto_renew
 * @property string|null $payment_method_id
 * @property string|null $payment_method_title
 * @property Carbon|null $renew_reminded_at
 * @property int $renew_attempts
 * @property Carbon|null $renew_attempted_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $promo_variant
 * @property Carbon|null $promo_shown_at
 * @property Carbon|null $promo_clicked_at
 * @property Carbon|null $discount_until
 * @property Carbon|null $discount_used_at
 * @property Carbon|null $update_offer_at
 * @property Carbon|null $update_offer_until
 * @property Carbon|null $update_offer_used_at
 * @property Carbon|null $news_unsubscribed_at
 * @property Carbon|null $marketing_consent_at
 * @property string|null $marketing_consent_ip
 * @property string|null $marketing_consent_source
 * @property string|null $marketing_consent_version
 * @property Carbon|null $marketing_revoked_at
 * @property string|null $vk_id
 * @property string|null $google_id
 * @property bool $is_guest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $segment
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'trial_used' => 'boolean',
            'plan_until' => 'datetime',
            'auto_renew' => 'boolean',
            'renew_reminded_at' => 'datetime',
            'renew_attempted_at' => 'datetime',
            'is_guest' => 'boolean',
            'promo_shown_at' => 'datetime',
            'promo_clicked_at' => 'datetime',
            'discount_until' => 'datetime',
            'discount_used_at' => 'datetime',
            'update_offer_at' => 'datetime',
            'update_offer_until' => 'datetime',
            'update_offer_used_at' => 'datetime',
            'news_unsubscribed_at' => 'datetime',
            'marketing_consent_at' => 'datetime',
            'marketing_revoked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Внешний ключ снёс бы презентации каскадом на уровне базы,
        // в обход событий модели — и PDF остались бы на диске.
        static::deleting(function (User $user) {
            $user->presentations()->cursor()->each->delete();
        });
    }

    /**
     * Права администратора живут в ADMIN_EMAILS, а не в базе:
     * колонку можно выставить миграцией, сидом или дырой в приложении,
     * а окружение на сервере меняют руками.
     */
    public function isAdmin(): bool
    {
        return in_array(mb_strtolower($this->email), config('admin.emails', []), true);
    }

    /**
     * Только настоящие пользователи, без гостей, которые пробуют сервис
     * до регистрации: для админки, метрик и рассылок.
     *
     * @param  Builder<User>  $query
     */
    public function scopeReal(Builder $query): void
    {
        $query->where('users.is_guest', false);
    }

    /**
     * Письма гостю не шлём: адрес у него служебный (*@guest.invalid),
     * и такое письмо вернулось бы отказом, портя репутацию отправителя.
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->is_guest ? null : $this->email;
    }

    /** @return HasMany<Presentation, $this> */
    public function presentations(): HasMany
    {
        return $this->hasMany(Presentation::class)->latest();
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<SupportMessage, $this> */
    public function supportMessages(): HasMany
    {
        return $this->hasMany(SupportMessage::class);
    }

    /** @return HasMany<ApiCall, $this> */
    public function apiCalls(): HasMany
    {
        return $this->hasMany(ApiCall::class);
    }

    public function hasCredits(): bool
    {
        return $this->balance() > 0 || ! $this->trial_used;
    }

    /** Месячный тариф оплачен и его 30 дней ещё не прошли */
    public function planActive(): bool
    {
        return $this->plan !== null && $this->plan_until !== null && $this->plan_until->isFuture();
    }

    /** Сколько правок через ИИ доступно на одну презентацию — по тарифу */
    public function aiEditsLimit(): int
    {
        $limits = (array) config('billing.ai_edits');

        // Админам — с запасом: проверять правки через ИИ, не упираясь в тариф
        if ($this->isAdmin()) {
            return (int) ($limits['admin'] ?? 100);
        }

        $plan = $this->planActive() ? (string) $this->plan : 'default';

        return (int) ($limits[$plan] ?? $limits['default'] ?? 0);
    }

    /** Генерации тарифа: после конца месяца — ноль, они не переносятся */
    public function planCredits(): int
    {
        return $this->planActive() ? (int) $this->plan_credits : 0;
    }

    /** Сколько генераций можно потратить сейчас: тарифные + разовые */
    public function balance(): int
    {
        return $this->planCredits() + (int) $this->credits;
    }

    /**
     * Оплачен месячный тариф.
     *
     * Тариф идёт — добавляем месяц к его концу и генерации к остатку:
     * человек оплатил следующий месяц заранее. Кончился — новый месяц
     * с сегодняшнего дня, остаток прошлого не переносится. Оплачены оба
     * тарифа — действует последний оплаченный.
     */
    public function grantPlan(Package $package, bool $renewal = false): void
    {
        DB::transaction(function () use ($package, $renewal) {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            $active = $locked->planActive();

            $locked->forceFill([
                'plan' => $package->key,
                'plan_until' => ($active ? $locked->plan_until : now())->copy()->addDays(Package::DAYS),
                // Автопродление — это новый месяц: остаток прошлого не
                // переносится. Ручная оплата раньше срока — доплата вперёд
                'plan_credits' => ($active && ! $renewal ? (int) $locked->plan_credits : 0) + $package->credits,
                'renew_attempts' => 0,
                'renew_attempted_at' => null,
                'renew_reminded_at' => null,
            ])->save();
        });

        $this->refresh();
    }

    /** Подписка продлится сама: включено и есть сохранённая карта */
    public function renewsAutomatically(): bool
    {
        return $this->auto_renew && filled($this->payment_method_id) && $this->plan !== null;
    }

    /**
     * Списывает одну генерацию: сначала купленную, а когда их нет — пробную.
     *
     * Возвращает, чем именно заплатили: 'plan' — генерацией месячного
     * тарифа (они сгорают, поэтому первыми), 'credit' — разовой,
     * 'trial' — пробной, null — платить было нечем.
     * Это важно знать для возврата: пробная генерация не стоила денег,
     * и возвращать за неё кредит нельзя.
     *
     * Всё внутри транзакции с блокировкой строки: без неё два
     * одновременных запроса успевают оба пройти проверку остатка
     * и списать по кредиту с одного и того же баланса.
     */
    public function spendCredit(): ?string
    {
        $spent = DB::transaction(function (): ?string {
            $locked = static::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return null;
            }

            // Сначала тарифные: они сгорят в конце месяца, разовые — нет
            if ($locked->planCredits() > 0) {
                $locked->decrement('plan_credits');

                return 'plan';
            }

            // Потом купленные разовые: за них человек заплатил и ждёт полную
            // версию. Пробная даёт бесплатную, с водяным знаком, —
            // тратить её раньше купленной значило бы обмануть ожидания
            if ($locked->credits > 0) {
                $locked->decrement('credits');

                return 'credit';
            }

            if (! $locked->trial_used) {
                $locked->forceFill(['trial_used' => true])->save();

                return 'trial';
            }

            return null;
        });

        if ($spent) {
            $this->refresh();
        }

        return $spent;
    }

    /**
     * Возврат, если генерация упала по нашей вине.
     *
     * Возвращаем ровно то, что списали. Раньше здесь всегда
     * прибавлялся кредит — и человек, у которого сгорела пробная
     * генерация, получал взамен настоящий кредит. Несколько сбоев
     * подряд — и на балансе три-четыре генерации без единой оплаты.
     *
     * null означает, что не списывали ничего (перезапуск застрявшей
     * задачи) — тогда и возвращать нечего.
     */
    public function refundCredit(?string $spent): void
    {
        match ($spent) {
            'trial' => $this->forceFill(['trial_used' => false])->save(),
            'credit' => $this->increment('credits'),
            'plan' => $this->increment('plan_credits'),
            default => null,
        };
    }
}
