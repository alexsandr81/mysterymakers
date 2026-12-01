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
        // Ссылки на страницы витрины получают префикс /ru, когда сайт открыт на русском (см. App\Support\LocaleUrl)
        URL::formatPathUsing(fn (string $path, $route) => LocaleUrl::formatPath($path, $route));
    }
}
