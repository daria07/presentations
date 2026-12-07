<?php

namespace App\Listeners;

use App\Jobs\SendTrialFollowUp;
use App\Models\User;
use Illuminate\Auth\Events\Registered;

/**
 * При регистрации ставим письмо-напоминание через config('billing.follow_up_minutes')
 * минут. Отправлять ли его, решает сама задача в момент отправки.
 *
 * Laravel находит слушателя сам (app/Listeners) — Event::listen не нужен.
 */
class ScheduleTrialFollowUp
{
    public function handle(Registered $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        SendTrialFollowUp::dispatch($event->user->id)
            ->delay(now()->addMinutes((int) config('billing.follow_up_minutes', 90)));
    }
}
