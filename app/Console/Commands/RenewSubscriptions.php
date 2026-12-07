<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionReminder;
use App\Mail\SubscriptionRenewalFailed;
use App\Models\User;
use App\Services\Billing\Billing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Автопродление подписок. Запускается каждый час (routes/console.php).
 *
 *   1. За сутки до конца месяца — письмо «завтра спишем 499 ₽ с карты *4242»
 *      (один раз за период).
 *   2. За час до конца — списание с сохранённой карты. Новый месяц —
 *      новые генерации, остаток прошлого не переносится.
 *   3. Не прошло — пробуем ещё раз через сутки. После config('billing.renewal.attempts')
 *      неудач выключаем автопродление и пишем человеку.
 *
 * Отключил автопродление — ничего не списываем, подписка доживает
 * оплаченный месяц.
 */
class RenewSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew';

    protected $description = 'Письма перед продлением и списания по подпискам с автопродлением';

    public function handle(): int
    {
        if (! Billing::recurring()) {
            $this->line('Автопродление выключено (BILLING_RECURRING).');

            return self::SUCCESS;
        }

        $attempts = (int) config('billing.renewal.attempts', 3);
        $renewing = fn () => User::query()->real()
            ->where('auto_renew', true)
            ->whereNotNull('payment_method_id')
            ->whereNotNull('plan')
            ->whereNotNull('plan_until');

        // 1. Письмо за сутки
        $renewing()
            ->whereNull('renew_reminded_at')
            ->where('plan_until', '>', now())
            ->where('plan_until', '<=', now()->addHours((int) config('billing.renewal.remind_hours', 24)))
            ->each(function (User $user) {
                Mail::to($user->email)->send(new SubscriptionReminder($user));
                $user->forceFill(['renew_reminded_at' => now()])->save();
                $this->line("Напомнили: {$user->email}");
            });

        // 2. Списание — за час до конца месяца или позже, если прошлая попытка не прошла
        $renewing()
            ->where('plan_until', '<=', now()->addHour())
            ->where('renew_attempts', '<', $attempts)
            ->where(fn ($q) => $q->whereNull('renew_attempted_at')
                ->orWhere('renew_attempted_at', '<', now()->subHours(23)))
            ->each(function (User $user) {
                try {
                    $payment = Billing::make()->renew($user);
                    $this->line("Продление {$user->email}: ".($payment?->status->value ?? 'пропущено'));
                } catch (Throwable $e) {
                    report($e);
                    $user->increment('renew_attempts');
                }
            });

        // 3. Попытки кончились — выключаем и сообщаем
        $renewing()
            ->where('renew_attempts', '>=', $attempts)
            ->each(function (User $user) {
                $title = (string) config("billing.packages.{$user->plan}.title", $user->plan);
                $user->forceFill(['auto_renew' => false])->save();
                Mail::to($user->email)->send(new SubscriptionRenewalFailed($user, $title));
                $this->line("Автопродление выключено после неудач: {$user->email}");
            });

        return self::SUCCESS;
    }
}
