<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Setting;

/**
 * Служебные теги для поисковиков: canonical, robots (index / noindex), hreflang, картинка для превью, микроразметка.
 */
class Seo
{
    /** Параметры поиска, фильтров и сортировки: такие страницы не индексируются (их тысячи вариантов) */
    public const FILTER_KEYS = ['q', 'min', 'max', 'in_stock', 'attr', 'dia', 'hol', 'sort'];

    /** Служебные страницы витрины, которым нечего делать в поиске */
    public const NOINDEX_ROUTES = ['cart.index', 'checkout', 'checkout.done', 'login', 'register', 'password.request', 'password.reset', 'account'];

    private const LISTING_ROUTES = ['home', 'catalog', 'catalog.category'];

    /** @return array{canonical: string, robots: string, alternates: array<string, string>} */
    public static function meta(): array
    {
        $request = request();
        $route = $request->route();
        $base = LocaleUrl::baseName($route);

        $robots = 'index, follow';
        if (in_array($base, self::NOINDEX_ROUTES, true)
            || (in_array($base, self::LISTING_ROUTES, true) && $request->hasAny(self::FILTER_KEYS))) {
            $robots = 'noindex, follow';
        }

        // Номер страницы списка (2, 3…) входит в адрес: у каждой страницы свой canonical
        $page = (int) $request->query('page', 1);
        $keep = $page > 1 ? ['page'] : [];

        // «Все товары» (/catalog) — та же главная, основным считаем адрес главной
        $alternates = $base === 'catalog'
            ? self::alternatesFor('home', [], $page > 1 ? ['page' => $page] : [])
            : LocaleUrl::alternates($route, $keep);

        return [
            'canonical' => $alternates[app()->getLocale()] ?? url()->current(),
            'robots' => $robots,
            'alternates' => $robots === 'index, follow' ? $alternates : [],
        ];
    }

    /** Адреса маршрута на обоих языках */
    public static function alternatesFor(string $name, array $params = [], array $query = []): array
    {
        $out = [];
        foreach (LocaleUrl::LOCALES as $locale) {
            $out[$locale] = LocaleUrl::in($locale, fn () => route($name, $params + $query));
        }

        return $out;
    }

    /** Картинка для превью ссылки, если у страницы нет своей: первый активный баннер */
    public static function defaultImage(): ?string
    {
        static $url = false;
        if ($url === false) {
            $banner = Banner::where('is_active', true)->orderBy('sort')->orderBy('id')->first();
            $url = $banner?->image_url;
        }

        return $url;
    }

    /** Микроразметка магазина (для главной): название, адрес сайта, телефоны, почта */
    public static function organization(): array
    {
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => Setting::siteName(),
            'url' => route('home'),
        ];
        if ($description = Setting::description() ?: Setting::tagline()) {
            $ld['description'] = $description;
        }
        if ($image = self::defaultImage()) {
            $ld['image'] = $image;
        }
        $phones = Setting::phones();
        if ($phones) {
            $ld['telephone'] = $phones[0];
            $ld['contactPoint'] = array_map(fn ($phone) => [
                '@type' => 'ContactPoint', 'telephone' => $phone, 'contactType' => 'customer service', 'availableLanguage' => ['uk', 'ru'],
            ], $phones);
        }
        if ($email = Setting::get('email')) {
            $ld['email'] = $email;
        }

        return $ld;
    }

    /** Хлебные крошки: Главная › Категория › Подкатегория [› Товар] */
    public static function breadcrumbs(?Category $category, ?string $lastName = null, ?string $lastUrl = null): array
    {
        $items = [[Setting::siteName(), route('home')]];
        if ($category) {
            if ($category->parent) {
                $items[] = [$category->parent->name, route('catalog.category', $category->parent)];
            }
            $items[] = [$category->name, route('catalog.category', $category)];
        }
        if ($lastName !== null) {
            $items[] = [$lastName, $lastUrl];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $i) => array_filter([
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1],
            ], fn ($v) => $v !== null), $items, array_keys($items)),
        ];
    }

    /** JSON-LD в виде готового тега <script> */
    public static function jsonLd(array $data): string
    {
        return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    }
}
