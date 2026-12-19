<?php

namespace App\Providers;

use App\Support\LocaleUrl;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Часовой пояс магазина (даты заказов, дашборда, копий): APP_TIMEZONE в .env, по умолчанию Киев.
        // Стандартный config/app.php не читает APP_TIMEZONE (там жёстко UTC), поэтому задаём здесь.
        $tz = (string) config('shop.timezone', 'Europe/Kyiv');
        if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }

        // Ссылки на страницы витрины получают префикс /ru, когда сайт открыт на русском (см. App\Support\LocaleUrl)
        URL::formatPathUsing(fn (string $path, $route) => LocaleUrl::formatPath($path, $route));
    }
}
