<?php

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Mail\TrialFollowUp;
use App\Models\Presentation;
use App\Models\User;
use App\Services\Billing\Discount;
use App\Support\MarketingConsent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Второе касание: через полтора часа после регистрации, если человек
 * так и не заплатил, — письмо со ссылкой на его пробную презентацию
 * и скидкой. Платят обычно в первые минуты, и пока тема свежа,
 * напоминание работает лучше всего.
 *
 * Письмо со скидкой — реклама, поэтому только тем, кто дал согласие
 * на рекламные письма (MarketingConsent) и не отписался. Ставит задачу
 * Listeners\ScheduleTrialFollowUp при регистрации; всё проверяем здесь,
 * в момент отправки: за полтора часа человек мог и заплатить.
 */
class SendTrialFollowUp implements ShouldQueue
{
    use Queueable;

    public const CAMPAIGN = 'trial-follow-up';

    public function __construct(public int $userId) {}

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user instanceof User || $user->is_guest
            || ! MarketingConsent::has($user)
            || $user->news_unsubscribed_at !== null
            || $user->payments()->where('status', PaymentStatus::Paid)->exists()) {
            return;
        }

        // Ссылка — на готовую пробную: ради неё письмо и пишется
        $presentation = $user->presentations()
            ->whereNull('unlocked_at')
            ->whereNotNull('file_path')
            ->first();

        if (! $presentation instanceof Presentation || ! $presentation->isReady()) {
            return;
        }

        // Один раз на человека, даже если задача повторится
        $inserted = DB::table('mail_sends')->insertOrIgnore([
            'campaign' => self::CAMPAIGN,
            'user_id' => $user->id,
            'created_at' => now(),
        ]);

        if ($inserted === 0) {
            return;
        }

        // Включаем скидку за кончившиеся генерации (обычно 30% на 48 часов);
        // если идёт скидка побольше — в письме будет она
        Discount::claim($user);

        Mail::to($user->email)->send(new TrialFollowUp($user, $presentation, Discount::current($user->refresh())));
    }
}
