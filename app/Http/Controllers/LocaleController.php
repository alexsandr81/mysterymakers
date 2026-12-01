<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Support\LocaleUrl;
use Illuminate\Http\Request;

/**
 * Старый адрес переключения языка (/lang/uk, /lang/ru). Переключатель в шапке теперь ведёт сразу на страницу
 * другого языка; этот адрес оставлен для старых ссылок: запоминает язык и открывает ту же страницу на нём.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);
        session(['locale' => $locale]);

        $target = LocaleUrl::in($locale, fn () => route('home'));
        try {
            $previous = Request::create(url()->previous());
            if ($previous->getHost() === $request->getHost()) {
                $route = app('router')->getRoutes()->match($previous);
                $base = LocaleUrl::baseName($route);
                if (LocaleUrl::isLocalized($base)) {
                    $target = LocaleUrl::in($locale, fn () => route($base, $route->parameters() + $previous->query()));
                }
            }
        } catch (\Throwable $e) {
            // предыдущую страницу не удалось разобрать — открываем главную
        }

        return redirect($target);
    }
}
