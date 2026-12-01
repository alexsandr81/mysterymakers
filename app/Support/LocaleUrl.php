<?php

namespace App\Support;

use Illuminate\Routing\Route;

/**
 * Языковые адреса витрины: украинская версия без префикса (/product/x), русская — с префиксом /ru (/ru/product/x).
 * Так у каждой языковой версии свой адрес, и поисковики индексируют обе.
 *
 * Все маршруты витрины зарегистрированы дважды (routes/web.php): «product» и «ru.product».
 * Код и шаблоны везде пишут просто route('product', …) — нужный префикс подставляется сам
 * по текущему языку (см. formatPath, подключено в AppServiceProvider).
 */
class LocaleUrl
{
    public const LOCALES = ['uk', 'ru'];

    public const DEFAULT = 'uk';

    /** Язык с префиксом в адресе */
    public const PREFIXED = 'ru';

    /** Временно строить ссылки на другом языке (для hreflang, переключателя языка и карты сайта) */
    private static ?string $forced = null;

    public static function in(string $locale, callable $callback): mixed
    {
        $previous = self::$forced;
        self::$forced = $locale;
        try {
            return $callback();
        } finally {
            self::$forced = $previous;
        }
    }

    /** Подставляет или убирает префикс /ru в адресе маршрута витрины */
    public static function formatPath(string $path, mixed $route): string
    {
        $name = $route instanceof Route ? $route->getName() : null;
        if (! $name) {
            return $path;
        }

        $isPrefixed = str_starts_with($name, self::PREFIXED . '.');
        $base = $isPrefixed ? substr($name, strlen(self::PREFIXED) + 1) : $name;
        if (! self::isLocalized($base)) {
            return $path;
        }

        $wantPrefix = (self::$forced ?? app()->getLocale()) === self::PREFIXED;
        $prefix = '/' . self::PREFIXED;

        if ($wantPrefix && ! $isPrefixed) {
            return $path === '/' ? $prefix : $prefix . $path;
        }
        if (! $wantPrefix && $isPrefixed) {
            $rest = substr($path, strlen($prefix));

            return $rest === '' || $rest === false ? '/' : $rest;
        }

        return $path;
    }

    /** Маршрут витрины, у которого есть обе языковые версии */
    public static function isLocalized(?string $baseName): bool
    {
        return $baseName !== null && $baseName !== '' && app('router')->getRoutes()->hasNamedRoute(self::PREFIXED . '.' . $baseName);
    }

    /** Имя маршрута без языкового префикса: ru.product → product */
    public static function baseName(?Route $route): ?string
    {
        $name = $route?->getName();
        if ($name && str_starts_with($name, self::PREFIXED . '.')) {
            $name = substr($name, strlen(self::PREFIXED) + 1);
        }

        return $name;
    }

    /**
     * Адрес текущей страницы на каждом языке: ['uk' => …, 'ru' => …].
     * $query — какие параметры строки запроса сохранить (null — все). Пусто, если страница не «языковая».
     */
    public static function alternates(?Route $route = null, ?array $query = null): array
    {
        $route ??= request()->route();
        $base = self::baseName($route);
        if (! $route || ! self::isLocalized($base)) {
            return [];
        }

        $params = $route->parameters();
        $all = request()->query();
        $keep = $query === null ? $all : array_intersect_key($all, array_flip($query));

        $out = [];
        foreach (self::LOCALES as $locale) {
            $out[$locale] = self::in($locale, fn () => route($base, $params + $keep));
        }

        return $out;
    }
}
