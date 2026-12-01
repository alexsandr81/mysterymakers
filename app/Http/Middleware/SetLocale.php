<?php

namespace App\Http\Middleware;

use App\Support\LocaleUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Язык страницы.
 * - Страницы витрины: язык задан адресом (SetLocale:uk — без префикса, SetLocale:ru — /ru/…) и запоминается в сессии.
 * - Служебные адреса (подсказки Новой Почты, вход через Google, админка): язык из сессии — тот, на котором человек был на сайте.
 */
class SetLocale
{
    public const LOCALES = LocaleUrl::LOCALES;

    public function handle(Request $request, Closure $next, ?string $fromUrl = null): Response
    {
        $locale = $fromUrl ?? ($request->hasSession() ? $request->session()->get('locale') : null) ?? config('app.locale');
        $locale = in_array($locale, self::LOCALES, true) ? $locale : LocaleUrl::DEFAULT;
        app()->setLocale($locale);

        if ($fromUrl && $request->hasSession() && $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
