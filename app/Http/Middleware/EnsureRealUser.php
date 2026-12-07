<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Закрывает от гостя (пробует сервис без регистрации) то, что требует
 * аккаунта: оплату, скачивание, редактирование, чат, настройки.
 *
 * Гостя отправляем на регистрацию и запоминаем, куда он шёл: после
 * регистрации Fortify вернёт его туда же — например, к оплате
 * его презентации.
 */
class EnsureRealUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_guest) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403, 'Зарегистрируйтесь, чтобы продолжить.');
        }

        return redirect()->guest(route('register'))
            ->with('status', 'Зарегистрируйтесь, чтобы сохранить презентацию, скачать её и редактировать. Это бесплатно и займёт минуту.');
    }
}
