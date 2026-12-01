@extends('layouts.app')

@php
    $siteName = \App\Models\Setting::siteName();
    $isFiltered = request()->hasAny(\App\Support\Seo::FILTER_KEYS);
    $firstPage = $products->currentPage() === 1;
    // Текст категории: под товарами (только на первой странице без фильтров) и в описании страницы для поисковиков
    $categoryText = $category ? trim((string) $category->description) : '';
    $pageSuffix = $firstPage ? '' : ' — ' . __('shop.seo_page', ['n' => $products->currentPage()]);
@endphp

@section('title', ($category?->name ?? ($q !== '' ? __('shop.found_for') . ' «' . $q . '»' : __('shop.all_products'))) . $pageSuffix)

@if(!empty($isHome) && !$isFiltered)
    {{-- Главная: «MysteryMakers — майстерня виробів з фанери» --}}
    @section('full_title', $siteName . (\App\Models\Setting::tagline() ? ' — ' . \App\Models\Setting::tagline() : '') . $pageSuffix)
@endif

@if($category)
    @section('description', \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $categoryText), 160) ?: __('shop.seo_category_description', ['name' => $category->name, 'site' => $siteName]))
    @push('head')
        {!! \App\Support\Seo::jsonLd(\App\Support\Seo::breadcrumbs($category)) !!}
    @endpush
@elseif(!empty($isHome) && !$isFiltered && $firstPage)
    @push('head')
        {!! \App\Support\Seo::jsonLd(\App\Support\Seo::organization()) !!}
    @endpush
@endif

@section('content')
@isset($banners)@include('partials.banner-slider')@endisset
@php $topCategories = \App\Models\Category::whereNull('parent_id')->with('children')->orderBy('sort')->get(); @endphp

<div class="layout">
    <aside class="sidebar">
        <h3>{{ __('shop.categories') }}</h3>
        <ul class="tree">
            <li><a href="{{ route('catalog') }}" class="{{ !$category ? 'active' : '' }}">{{ __('shop.all_products') }}</a></li>
            @foreach($topCategories as $c)
                <li>
                    @if($c->children->isNotEmpty())
                        {{-- Категория с подкатегориями: раскрывающийся список (открыт, если выбрана она или её подкатегория) --}}
                        <details class="tree__group" @if($category && ($category->id === $c->id || $category->parent_id === $c->id)) open @endif>
                            <summary>
                                <a href="{{ route('catalog.category', $c) }}" class="{{ $category?->id === $c->id ? 'active' : '' }}">{{ $c->name }}</a>
                            </summary>
                            <ul>
                                @foreach($c->children as $child)
                                    <li><a href="{{ route('catalog.category', $child) }}" class="{{ $category?->id === $child->id ? 'active' : '' }}">{{ $child->name }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        <a href="{{ route('catalog.category', $c) }}" class="{{ $category?->id === $c->id ? 'active' : '' }}">{{ $c->name }}</a>
                    @endif
                </li>
            @endforeach
        </ul>

        <form method="GET" class="filters" id="filters-form">
            <h3>{{ __('shop.filters') }}</h3>
            @if($q !== '')<input type="hidden" name="q" value="{{ $q }}">@endif
            <label>{{ __('shop.price_from') }}</label>
            <div class="row">
                <input type="number" name="min" min="0" value="{{ request('min') }}">
                <span>{{ __('shop.price_to') }}</span>
                <input type="number" name="max" min="0" value="{{ request('max') }}">
            </div>
            <label class="check"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> {{ __('shop.only_in_stock') }}</label>

            @if($holidays->isNotEmpty())
                <div class="filter-group">
                    <strong>{{ __('shop.holidays') }}</strong>
                    @foreach($holidays as $h)
                        <label class="check">
                            <input type="checkbox" name="hol[]" value="{{ $h->id }}" @checked(in_array($h->id, $selectedHolidays, true))>
                            {{ $h->name }}
                        </label>
                    @endforeach
                </div>
            @endif

            @if($diameters)
                <div class="filter-group">
                    <strong>{{ __('shop.diameter') }}</strong>
                    @foreach($diameters as $d)
                        <label class="check">
                            <input type="checkbox" name="dia[]" value="{{ $d }}" @checked(in_array($d, $selectedDiameters, true))>
                            ⌀ {{ $d }} {{ __('shop.mm') }}
                        </label>
                    @endforeach
                </div>
            @endif

            @foreach($filters as $characteristic)
                <div class="filter-group">
                    <strong>{{ $characteristic->name }}</strong>
                    @foreach($characteristic->values as $value)
                        <label class="check">
                            <input type="checkbox" name="attr[{{ $characteristic->id }}][]" value="{{ $value->id }}"
                                   @checked(in_array($value->id, $selectedValues, true))>
                            {{ $value->title }}
                        </label>
                    @endforeach
                </div>
            @endforeach

            <input type="hidden" name="sort" value="{{ $sort }}">
            <button type="submit" class="btn btn--brand btn--block">{{ __('shop.apply') }}</button>
            @if(request()->hasAny(['min', 'max', 'in_stock', 'attr', 'dia', 'hol']))
                <a href="{{ $category ? route('catalog.category', $category) : route('catalog') }}" class="reset-link">{{ __('shop.reset') }}</a>
            @endif
        </form>
    </aside>

    <section class="content">
        <div class="content__head">
            <h1>
                @if($q !== '') {{ __('shop.found_for') }} «{{ $q }}»
                @else {{ $category?->name ?? __('shop.all_products') }}
                @endif
            </h1>
            {{-- Сортировка: каждая опция — готовая ссылка, все текущие фильтры сохраняются --}}
            <div class="sort">
                <select onchange="window.location = this.value" aria-label="{{ __('shop.sort') }}">
                    @foreach(['new' => 'sort_new', 'price_asc' => 'sort_price_asc', 'price_desc' => 'sort_price_desc'] as $key => $label)
                        <option value="{{ request()->fullUrlWithQuery(['sort' => $key, 'page' => null]) }}" @selected($sort === $key)>{{ __('shop.' . $label) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($products->count())
            <div class="grid">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pager">{{ $products->links('partials.pagination') }}</div>
        @else
            <p class="muted">{{ __('shop.nothing_found') }}</p>
        @endif

        @if($categoryText !== '' && $firstPage && !$isFiltered)
            <div class="category-text">{!! nl2br(e($categoryText)) !!}</div>
        @endif
    </section>
</div>

<script>
// Фильтры применяются сразу: поставили галочку — список обновился (кнопка «Застосувати» остаётся как запасной вариант)
(function () {
    var form = document.getElementById('filters-form');
    if (!form) return;
    var key = 'mm_filters_scroll';
    var timer;

    function submitNow() {
        clearTimeout(timer);
        try { sessionStorage.setItem(key, String(window.scrollY)); } catch (e) {}
        form.submit();
    }

    form.addEventListener('change', function (e) {
        var t = e.target;
        if (t.matches('input[type=checkbox]')) { submitNow(); }
        else if (t.matches('input[type=number]')) { clearTimeout(timer); timer = setTimeout(submitNow, 600); }
    });

    // После перезагрузки возвращаем прокрутку туда же, где были
    try {
        var y = sessionStorage.getItem(key);
        if (y !== null) { sessionStorage.removeItem(key); window.scrollTo(0, parseInt(y, 10) || 0); }
    } catch (e) {}
})();
</script>
@endsection
