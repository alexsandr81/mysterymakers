<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Базовые заголовки безопасности для всех страниц:
 * - сайт (и админку) нельзя встроить в чужой iframe — защита от «кликджекинга»;
 * - браузер не угадывает тип файла (загруженная картинка не выполнится как скрипт/HTML);
 * - на другие сайты не уходит полный адрес страницы (в нём бывают токены сброса пароля);
 * - по HTTPS браузер запоминает, что сайт открывается только по HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Frame-Options', 'SAMEORIGIN', false);
        $h->set('X-Content-Type-Options', 'nosniff', false);
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);

        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000', false);
        }

        // Страницы админки и личного кабинета не должны оседать в кэше браузера/прокси
        if ($request->is('admin', 'admin/*', 'account', 'account/*')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
