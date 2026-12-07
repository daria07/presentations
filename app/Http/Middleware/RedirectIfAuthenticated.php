<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated as Base;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * «Только для невошедших» (вход, регистрация, VK, Google) — но гостя,
 * который пробует сервис без регистрации, пускаем: ему как раз туда.
 */
class RedirectIfAuthenticated extends Base
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        if ($request->user()?->is_guest) {
            return $next($request);
        }

        return parent::handle($request, $next, ...$guards);
    }
}
