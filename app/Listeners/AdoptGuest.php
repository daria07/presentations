<?php

namespace App\Listeners;

use App\Http\Controllers\GuestTrialController;
use App\Models\ApiCall;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/**
 * Гость зарегистрировался или вошёл в свой аккаунт — забираем его
 * презентации в настоящий аккаунт, а гостевой удаляем.
 *
 * Слушаем вход, а не регистрацию: вход случается при любом пути —
 * форма регистрации, вход по почте в старый аккаунт, VK, Google, — а
 * регистрация бывает не у всех. За кем был гость, помнит сессия.
 *
 * Пробная потрачена гостем — значит, потрачена и в аккаунте: иначе
 * регистрация давала бы вторую бесплатную презентацию.
 *
 * Laravel находит слушателя сам (app/Listeners) — Event::listen не нужен.
 */
class AdoptGuest
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->is_guest || ! request()->hasSession()) {
            return;
        }

        $guestId = request()->session()->pull(GuestTrialController::SESSION);

        if (! $guestId || (int) $guestId === $user->id) {
            return;
        }

        $guest = User::query()->where('is_guest', true)->find((int) $guestId);

        if (! $guest) {
            return;
        }

        /*
           Куда вести после регистрации, если гость не шёл куда-то
           конкретно (к редактору, к скачиванию): готовая пробная —
           сразу к тарифам с превью именно его презентации, оплата
           откроет её без водяного знака. Ещё собирается — к ней.
        */
        $latest = Presentation::query()->where('user_id', $guest->id)->latest('id')->first();

        if ($latest && ! request()->session()->has('url.intended')) {
            request()->session()->put('url.intended', $latest->isReady() && $latest->isLocked()
                ? route('billing.index', ['for' => $latest->id])
                : route('presentations.show', $latest));
        }

        DB::transaction(function () use ($guest, $user) {
            Presentation::query()->where('user_id', $guest->id)->update(['user_id' => $user->id]);
            ApiCall::query()->where('user_id', $guest->id)->update(['user_id' => $user->id]);

            if ($guest->trial_used && ! $user->trial_used) {
                $user->forceFill(['trial_used' => true])->save();
            }

            $guest->delete();
        });
    }
}
