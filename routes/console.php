<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Гости, которые так и не зарегистрировались, — раз в сутки ночью
Schedule::command('guests:prune')->dailyAt('04:20');

// Автопродление подписок: письмо за сутки, списание за час до конца месяца
Schedule::command('subscriptions:renew')->hourly()->withoutOverlapping();
