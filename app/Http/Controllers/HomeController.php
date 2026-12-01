<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Request;

/** Главная страница = каталог (с фильтрами и деревом категорий слева); сверху — слайдер баннеров, если они есть */
class HomeController extends Controller
{
    public function index(Request $request)
    {
        return app(CatalogController::class)->index($request)->with([
            'banners' => Banner::where('is_active', true)->orderBy('sort')->orderBy('id')->get(),
            'isHome' => true,
        ]);
    }
}
