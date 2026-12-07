<?php

namespace App\Http\Middleware;

use App\Models\SupportMessage;
use App\Support\MetrikaGoal;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // Остаток генераций нужен в шапке на каждой странице,
                // иначе человек узнаёт о нуле только в момент отказа
                // Тарифные (на месяц) + разовые
                'credits' => $request->user()?->balance(),
                'trialUsed' => $request->user()?->trial_used,
                // Ссылка на кабинет показывается только своим
                'isAdmin' => (bool) $request->user()?->isAdmin(),
                // Пробует без регистрации: вместо меню профиля — «Зарегистрироваться»
                'isGuest' => (bool) $request->user()?->is_guest,
            ],
            // Цели Метрики от сервера: регистрация и подобное — App\Support\MetrikaGoal
            'goals' => fn () => $request->hasSession() ? (array) $request->session()->get(MetrikaGoal::SESSION, []) : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Чат с администратором: точка на кнопке «Написать нам» и
            // число диалогов с непрочитанным в меню админки
            'support' => fn () => $request->user() ? [
                'unread' => $request->user()->supportMessages()->unreadByUser()->count(),
                'adminUnread' => $request->user()->isAdmin()
                    ? SupportMessage::query()->unreadByAdmin()->distinct()->count('user_id')
                    : 0,
            ] : null,
        ];
    }
}
