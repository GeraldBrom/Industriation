@extends('layouts.app')

@section('title', $pageTitle ?? 'Поиск по каталогу')
@section('description', $pageDescription ?? 'Результаты поиска по каталогу товаров')

@push('structured_data')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'SearchResultsPage',
    'name' => $pageTitle ?? 'Поиск по каталогу',
    'description' => $pageDescription ?? 'Результаты поиска по каталогу товаров',
    'url' => request()->url(),
    'breadcrumb' => [
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($breadcrumbs ?? [])->map(function($item, $index) {
            $breadcrumbItem = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['label']
            ];
            if (isset($item['url'])) {
                $breadcrumbItem['item'] = $item['url'];
            }
            return $breadcrumbItem;
        })->values()->toArray()
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('content')
<div class="search-page">
    {{-- Хлебные крошки --}}
    @if(isset($breadcrumbs) && count($breadcrumbs) > 0)
        <x-navigation.breadcrumbs :items="$breadcrumbs" />
    @endif

    {{-- Заголовок страницы --}}
    <div class="search-page__header">
        <h1 class="search-page__title">
            {{ $pageTitle ?? 'Поиск по каталогу' }}
        </h1>
        
        @if(isset($query) && $query)
            <p class="search-page__query">
                Результаты поиска по запросу: <strong>"{{ $query }}"</strong>
            </p>
        @endif
    </div>

    {{-- Vue компонент поиска --}}
    <div class="search-page__form">
        <div data-vue-search-page></div>

        {{-- Fallback форма для случаев без JS --}}
        <noscript>
            <form method="GET" action="{{ route('search.index') }}" class="search-form">
                <div class="search-form__field">
                    <input type="text"
                           name="q"
                           value="{{ $query ?? '' }}"
                           placeholder="Поиск товаров..."
                           class="search-form__input"
                           required>
                    <button type="submit" class="search-form__button">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Найти
                    </button>
                </div>
            </form>
        </noscript>
    </div>

    {{-- Результаты поиска --}}
    <div class="search-page__content">
        @if(isset($categories) && count($categories) > 0)
            {{-- Найденные категории --}}
            <section class="search-page__categories">
                <h2 class="search-page__section-title">Категории</h2>
                
                <div class="search-categories">
                    @foreach($categories as $category)
                        <div class="search-categories__item">
                            <a href="{{ route('catalog.category', ['slug' => $category->getSlug()->getValue()]) }}" 
                               class="search-categories__link">
                                <h3 class="search-categories__name">{{ $category->getName() }}</h3>
                                
                                @if($category->getDescription())
                                    <p class="search-categories__description">
                                        {{ Str::limit($category->getDescription(), 150) }}
                                    </p>
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(isset($products) && count($products) > 0)
            {{-- Найденные товары --}}
            <section class="search-page__products">
                <h2 class="search-page__section-title">
                    Товары 
                    <span class="search-page__count">({{ $products->total() }})</span>
                </h2>
                
                <div class="catalog-products-grid">
                    @foreach($products as $product)
                        @php
                            $productData = is_array($product) ? $product : $product->toArray();
                            $productId = $productData['id'] ?? (is_object($product) ? $product->id : null);
                            $productSku = $productData['sku'] ?? (is_object($product) ? $product->sku : null);
                            $productSlug = $productData['slug'] ?? (is_object($product) ? $product->slug : null);
                            $productName = $productData['name'] ?? (is_object($product) ? $product->name : null);
                            $productPrice = $productData['price'] ?? (is_object($product) ? ($product->price ?? 0) : 0);
                            $productMainImage = $productData['main_image'] ?? (is_object($product) ? $product->main_image : null);
                            $productQuantity = $productData['quantity'] ?? (is_object($product) ? ($product->quantity ?? 0) : 0);
                            $productQuantityDays = $productData['quantity_days'] ?? (is_object($product) ? $product->quantity_days : null);
                        @endphp
                        <x-cards.product-card
                            :id="$productId"
                            :sku="$productSku"
                            :slug="$productSlug"
                            :name="$productName"
                            :price="$productPrice"
                            :unit="'шт.'"
                            :image="\App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($productMainImage)"
                            :stock="$productQuantity"
                            :showStatus="true"
                            :delivery_info="$productQuantityDays ? 'Поставка ' . $productQuantityDays . ' дн.' : ''"
                        />
                    @endforeach
                </div>
                
                @if(isset($pagination))
                    <div class="search-page__pagination">
                        {{ $pagination->appends(request()->query())->links() }}
                    </div>
                @endif
            </section>
        @endif

        @if((!isset($categories) || count($categories) === 0) && (!isset($products) || count($products) === 0) && isset($query) && $query)
            {{-- Ничего не найдено --}}
            <div class="search-page__empty">
                <div class="search-page__empty-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                
                <h3 class="search-page__empty-title">Ничего не найдено</h3>
                <p class="search-page__empty-description">
                    По запросу "{{ $query }}" ничего не найдено. Попробуйте изменить поисковый запрос.
                </p>
                
                <div class="search-page__empty-suggestions">
                    <p>Попробуйте:</p>
                    <ul>
                        <li>Проверить правильность написания</li>
                        <li>Использовать более общие термины</li>
                        <li>Использовать синонимы</li>
                        <li>Уменьшить количество слов в запросе</li>
                    </ul>
                </div>
                
                <a href="{{ route('catalog.index') }}" class="search-page__empty-link">
                    Перейти в каталог
                </a>
            </div>
        @endif
    </div>
</div>
@endsection


