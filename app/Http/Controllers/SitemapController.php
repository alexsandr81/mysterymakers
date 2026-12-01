<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\LocaleUrl;
use App\Support\Seo;

/**
 * Карта сайта для поисковиков: /sitemap.xml
 * Каждая страница — на обоих языках (украинский без префикса, русский /ru/…), со ссылками hreflang друг на друга.
 * Категории без товаров не попадают: пустые страницы поисковики считают «мусорными».
 */
class SitemapController extends Controller
{
    public function index()
    {
        $pages = [[Seo::alternatesFor('home'), null]];

        $activeCategoryIds = Product::active()->distinct()->pluck('category_id')->filter()->all();
        foreach (Category::with('children')->get() as $category) {
            $ids = array_merge([$category->id], $category->children->pluck('id')->all());
            if (array_intersect($ids, $activeCategoryIds)) {
                $pages[] = [Seo::alternatesFor('catalog.category', [$category]), $category->updated_at];
            }
        }
        foreach (Product::active()->get(['id', 'slug', 'updated_at']) as $product) {
            $pages[] = [Seo::alternatesFor('product', [$product]), $product->updated_at];
        }
        foreach (Page::where('is_published', true)->get(['id', 'slug', 'updated_at']) as $page) {
            $pages[] = [Seo::alternatesFor('page', [$page]), $page->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($pages as [$alternates, $updated]) {
            $links = '';
            foreach ($alternates as $locale => $href) {
                $links .= '<xhtml:link rel="alternate" hreflang="' . $locale . '" href="' . e($href) . '"/>';
            }
            $links .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . e($alternates[LocaleUrl::DEFAULT]) . '"/>';

            foreach ($alternates as $href) {
                $xml .= '  <url><loc>' . e($href) . '</loc>'
                    . ($updated ? '<lastmod>' . $updated->toAtomString() . '</lastmod>' : '')
                    . $links . "</url>\n";
            }
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
