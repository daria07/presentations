<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Удаляет гостей, которые попробовали сервис и так и не
 * зарегистрировались, вместе с их презентациями и файлами.
 *
 *   php artisan guests:prune
 */
class PruneGuests extends Command
{
    protected $signature = 'guests:prune';

    protected $description = 'Удалить старые гостевые аккаунты без регистрации';

    public function handle(): int
    {
        $before = now()->subDays((int) config('guest.prune_after_days'));
        $deleted = 0;

        User::query()
            ->where('is_guest', true)
            ->where('created_at', '<', $before)
            ->lazyById()
            ->each(function (User $guest) use (&$deleted) {
                // Через модель: она удалит и презентации с файлами
                $guest->delete();
                $deleted++;
            });

        $this->info("Удалено гостей: {$deleted}");

        return self::SUCCESS;
    }
}
