<?php

namespace App\Console\Commands;

use App\Mail\UpdateNews;
use App\Models\User;
use App\Services\Billing\UpdateOffer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Письмо «Мы обновились» тем, кто зарегистрировался до обновления.
 *
 *   php artisan news:update                         — сколько и кому, ничего не шлёт
 *   php artisan news:update --test=me@example.com   — одно письмо сразу, на этот адрес
 *   php artisan news:update --send                  — всем, через очередь
 *
 * Получатели — те, чьи презентации собраны ещё без картинок: делали
 * их до обновления. Им есть что сравнить, и именно им положена
 * скидка 50% (App\Services\Billing\UpdateOffer). Сделавшие хоть одну
 * презентацию — живые люди с рабочей почтой, а не случайные адреса:
 * подтверждение почты на сайте не включено, по нему не отобрать.
 * Вместе с письмом каждому возвращаем пробную презентацию: пусть
 * увидит картинки на своей теме, а не только на примере. В письме об
 * этом ни слова — подарок уже реклама, а согласия на неё у давних
 * пользователей нет. Пробную они найдут на сайте сами, скидка 50%
 * остаётся как была.
 *
 * Отписавшимся не шлём. Кому письмо уже ушло, записано в mail_sends —
 * повторный --send продолжит с того же места, а не начнёт сначала.
 */
class SendUpdateNews extends Command
{
    public const CAMPAIGN = 'update-2026-10';

    protected $signature = 'news:update
                            {--test= : Отправить одно письмо на этот адрес, сразу}
                            {--send : Отправить всем получателям через очередь}
                            {--per-minute=20 : Сколько писем в минуту, чтобы не попасть в спам}
                            {--force : Не спрашивать подтверждения}';

    protected $description = 'Служебное письмо «Мы обновились» давним пользователям';

    public function handle(): int
    {
        if ($test = $this->option('test')) {
            return $this->test((string) $test);
        }

        $cutoff = UpdateOffer::cutoff();

        if ($cutoff === null) {
            $this->error('Не задана граница регистрации: UPDATE_OFFER_REGISTERED_BEFORE.');

            return self::FAILURE;
        }

        $total = $this->recipients()->count();

        $this->components->twoColumnDetail('Презентации без картинок — до', $cutoff->timezone(config('admin.timezone'))->format('d.m.Y H:i').' (МСК)');
        $this->components->twoColumnDetail('Уже получили', (string) DB::table('mail_sends')->where('campaign', self::CAMPAIGN)->count());
        $this->components->twoColumnDetail('Осталось отправить', (string) $total);
        $this->components->twoColumnDetail('Из них вернём пробную', (string) $this->recipients()->where('trial_used', true)->count());

        foreach ($this->recipients()->limit(5)->pluck('email') as $email) {
            $this->line('  · '.$email);
        }

        if (! $this->option('send')) {
            $this->newLine();
            $this->line('Ничего не отправлено. Пробное письмо: --test=адрес, всем: --send');

            return self::SUCCESS;
        }

        if ($total === 0) {
            $this->info('Отправлять некому.');

            return self::SUCCESS;
        }

        $perMinute = max(1, (int) $this->option('per-minute'));
        $minutes = (int) ceil($total / $perMinute);

        if (! $this->option('force') && ! $this->confirm("Отправить {$total} писем и вернуть пробную? Уйдут примерно за {$minutes} мин.")) {
            return self::FAILURE;
        }

        $queued = 0;

        // Порциями по id: список может быть длинным
        $this->recipients()->chunkById(200, function ($users) use (&$queued, $perMinute) {
            foreach ($users as $user) {
                // Сначала запись, потом очередь: упадёт посередине —
                // повторный запуск не пришлёт письмо второй раз
                $inserted = DB::table('mail_sends')->insertOrIgnore([
                    'campaign' => self::CAMPAIGN,
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]);

                if ($inserted === 0) {
                    continue;
                }

                // Пробная — вместе с письмом: кто его получит, придёт
                // уже к бесплатной презентации с водяным знаком
                if ($user->trial_used) {
                    $user->forceFill(['trial_used' => false])->save();
                }

                Mail::to($user->email)->later(
                    now()->addSeconds((int) floor($queued * 60 / $perMinute)),
                    new UpdateNews($user),
                );

                $queued++;
            }
        });

        $this->info("Поставлено в очередь: {$queued}. Отправляет воркер, за ходом следите в storage/logs.");

        return self::SUCCESS;
    }

    /**
     * Получатели: делали презентации до обновления, то есть без
     * картинок; не отписались; письмо ещё не уходило.
     *
     * @return Builder<User>
     */
    private function recipients(): Builder
    {
        $cutoff = UpdateOffer::cutoff();

        return User::query()->real()
            ->where('created_at', '<', $cutoff)
            ->whereHas('presentations', fn ($q) => $q->where('created_at', '<', $cutoff))
            ->whereNull('news_unsubscribed_at')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('mail_sends')
                ->whereColumn('mail_sends.user_id', 'users.id')
                ->where('mail_sends.campaign', self::CAMPAIGN))
            ->orderBy('id');
    }

    /** Одно письмо сразу, мимо очереди: чтобы увидеть ошибку почты здесь же */
    private function test(string $email): int
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Это не похоже на адрес почты.');

            return self::FAILURE;
        }

        // Адрес чей-то из пользователей — ссылка отписки будет настоящей
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first();

        try {
            Mail::to($email)->sendNow(new UpdateNews($user));
        } catch (Throwable $e) {
            $this->error('Не отправилось: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Отправлено на {$email}. Почтовый драйвер: ".config('mail.default').'.');

        if (config('mail.default') === 'log') {
            $this->warn('Драйвер log: письмо не ушло, а записано в storage/logs/laravel.log.');
        }

        return self::SUCCESS;
    }
}
