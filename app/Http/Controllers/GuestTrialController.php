<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Attribution;
use App\Support\MetrikaGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * «Попробовать бесплатно» без регистрации.
 *
 * Сначала человек получает результат — готовую презентацию с водяным
 * знаком, — и только потом регистрацию и оплату. Под ним заводится
 * гостевой аккаунт: так весь путь (форма, вопросы, генерация, просмотр)
 * работает тем же кодом, что и у зарегистрированных.
 *
 * Гость входит «запомнив меня»: генерация идёт несколько минут, и
 * вернувшийся позже человек должен застать свою презентацию.
 *
 * Скачать, редактировать, поделиться, оплатить — только после
 * регистрации (middleware EnsureRealUser). При регистрации или входе
 * презентации гостя переезжают в настоящий аккаунт (Listeners\AdoptGuest).
 *
 * Каждая гостевая презентация стоит нам денег, поэтому:
 *   — одна пробная на браузер (кука guest_trial на год);
 *   — не больше config('guest.per_ip_daily') гостей с одного IP в сутки;
 *   — не больше config('guest.daily_cap') гостей всего в сутки.
 * Сверх этого — обычная регистрация.
 */
class GuestTrialController extends Controller
{
    public const COOKIE = 'guest_trial';

    public const SESSION = 'guest_user_id';

    public function __invoke(Request $request): RedirectResponse
    {
        $topic = Str::limit(trim((string) $request->query('topic', '')), 300, '');
        $create = route('presentations.create', array_filter(['topic' => $topic]));

        // Уже в аккаунте — гостевом или настоящем: сразу к форме
        if ($request->user()) {
            return redirect($create);
        }

        if (! config('guest.enabled')) {
            return to_route('register');
        }

        if ($request->cookie(self::COOKIE) || ! $this->allowed($request)) {
            return to_route('register')->with('status', 'Зарегистрируйтесь — и продолжим: это займёт минуту.');
        }

        $guest = new User;
        $guest->forceFill([
            'name' => 'Гость',
            // .invalid — зарезервированный домен: письмо туда не уйдёт
            // никогда, а уникальность почты в таблице соблюдена
            'email' => 'guest-'.Str::uuid().'@guest.invalid',
            'password' => Str::random(48),
            'is_guest' => true,
            // Явно, а не умолчанием базы: модель сразу знает, что пробная не потрачена
            'trial_used' => false,
            'credits' => 0,
            ...Attribution::forUser($request),
        ])->save();

        Auth::login($guest, remember: true);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION, $guest->id);

        Cookie::queue(self::COOKIE, '1', 60 * 24 * 365);
        MetrikaGoal::flash('guest_start');

        return redirect($create);
    }

    /** Лимиты по IP и общий на сутки; удачная попытка их расходует */
    private function allowed(Request $request): bool
    {
        $ipKey = 'guest-trial:'.$request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, (int) config('guest.per_ip_daily'))) {
            return false;
        }

        $dayKey = 'guest-trial:day:'.now()->toDateString();
        Cache::add($dayKey, 0, now()->addDays(2));

        if ((int) Cache::get($dayKey, 0) >= (int) config('guest.daily_cap')) {
            return false;
        }

        RateLimiter::hit($ipKey, 24 * 60 * 60);
        Cache::increment($dayKey);

        return true;
    }
}
