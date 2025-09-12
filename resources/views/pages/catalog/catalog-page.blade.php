@extends('layouts.app')

@section('title', $pageTitle ?? 'Каталог')
@section('description', $pageDescription ?? 'Каталог промышленного оборудования - категории, товары и фильтры')

@push('structured_data')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $pageTitle ?? 'Каталог',
    'description' => $pageDescription ?? 'Каталог промышленного оборудования - категории, товары и фильтры',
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
<div class="catalog-page">
    {{-- Хлебные крошки --}}
    @if(isset($breadcrumbs) && count($breadcrumbs) > 0)
        <x-navigation.breadcrumbs :items="$breadcrumbs" />
    @endif

    {{-- Заголовок страницы --}}
    <div class="catalog-page__header">
        <h1 class="catalog-page__title">
            {{ $pageTitle ?? 'Каталог' }}
        </h1>
    </div>

    {{-- Основной контент каталога --}}
    <div class="catalog-page__content">
        @if(isset($childCategories) && count($childCategories) > 0)
            {{-- Дочерние категории с использованием нового компонента --}}
            <section class="catalog-page__subcategories">
                <div class="categories-card-grid">
                    @foreach($childCategories as $index => $childCategory)
                        <x-cards.categories-catalog-card 
                            :link="url($childCategory->getSlug()->getValue())"
                            :image="\App\Domain\Products\Domain\Entities\ProductImage::generateCategoryImageUrl($childCategory->getImage())"
                            :title="$childCategory->getName()"
                            :categoryType="'default'"
                            :description="$childCategory->getDescription()"
                            :productsCount="0"
                            :gradientIndex="$index % 10"
                        />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Показываем фильтры ВСЕГДА, если они есть (независимо от наличия товаров) --}}
        @if(isset($filters) && count($filters) > 0)
            </div> {{-- Закрываем container --}}
            <section class="catalog-page__products catalog-page__products--fullwidth">
                <div 
                    data-vue-catalog-filters
                    data-category-slug="{{ $category->getSlug()->getValue() ?? '' }}"
                    data-filters-data="{{ json_encode($filters) }}"
                    id="catalog-filters-{{ uniqid() }}"
                >
                    {{-- Показываем серверные фильтры сразу, Vue подхватит их --}}
                    <x-catalog.filters-bar :filters="$filters" />
                </div>
            </section>
            <div class="container"> {{-- Открываем container обратно --}}
        @endif

        @if((!isset($childCategories) || count($childCategories) === 0) && (!isset($products) || count($products) === 0))
            {{-- Пустое состояние --}}
            <div class="catalog-page__empty">
                <div class="catalog-page__empty-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 7V17C3 18.1046 3.89543 19 5 19H19C20.1046 19 21 18.1046 21 17V7M3 7L12 2L21 7M3 7L12 13L21 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                
                <h3 class="catalog-page__empty-title">Раздел пуст</h3>
                <p class="catalog-page__empty-description">
                    @if(isset($filters) && count($filters) > 0)
                        Товары с такими фильтрами не найдены. Попробуйте изменить параметры поиска.
                    @else
                        В данном разделе каталога пока нет товаров или подкатегорий.
                    @endif
                </p>
                
                @if(isset($filters) && count($filters) > 0)
                    <button class="catalog-page__empty-link catalog-page__clear-filters" onclick="window.location.href = window.location.pathname">
                        Очистить фильтры
                    </button>
                @else
                    <a href="{{ route('home') }}" class="catalog-page__empty-link">
                        Вернуться на главную
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>

@if(isset($products) && count($products) > 0)
    {{-- Товары в категории - выносим за пределы контейнера --}}
    </div> {{-- Закрываем container --}}
    <section class="catalog-page__products catalog-page__products--fullwidth">
        <div class="catalog-page__products-container">
            <div class="catalog-products-grid" id="products-grid" 
                 data-has-more-pages="{{ isset($products) && count($products) >= 40 ? 'true' : 'false' }}"
                 data-products-count="{{ count($products) }}">
                @foreach($products as $index => $product)
                    @php
                        // Подготавливаем изображения для галереи
                        $images = [];
                        if (!empty($product->main_image)) {
                            $images[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product->main_image);
                        }
                        
                        // Добавляем дополнительные изображения, если они есть
                        if (isset($product->product_images) && is_array($product->product_images)) {
                            foreach ($product->product_images as $img) {
                                if (!empty($img['url']) && $img['url'] !== $product->main_image) {
                                    $images[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($img['url']);
                                }
                            }
                        }
                        
                        // Если нет изображений, используем заглушку
                        if (empty($images)) {
                            $images = [\App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl(null)];
                        }
                    @endphp
                    
                    <x-cards.product-card 
                        :id="$product->id"
                        :sku="$product->sku"
                        :slug="$product->slug"
                        :name="$product->name"
                        :price="$product->price ?? 0"
                        :unit="'шт.'"
                        :image="$images[0]"
                        :images="$images"
                        :stock="$product->quantity ?? 0"
                        :showStatus="true"
                        :delivery_info="$product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : ''"
                    />
                    
                    @if($index === 9 && count($products) > 10)
                        {{-- Закрываем сетку товаров после 20-го товара --}}
            </div>
            
            {{-- Компонент "Связаться с менеджером" после 20-го товара --}}
            <div id="call-us-catalog-container">
                <x-ui.call-us-catalog />
            </div>
            
            {{-- Открываем новую сетку для остальных товаров --}}
            <div class="catalog-products-grid" id="products-grid-continued">
                    @endif
                    
                    @if($index === 19 && count($products) > 20)
                        {{-- Закрываем сетку товаров после 30-го товара --}}
            </div>
            
            {{-- Компонент "Наши преимущества" после 30-го товара --}}
            <div id="our-features-catalog-container">
                <x-ui.our-features-catalog />
            </div>
            
            {{-- Открываем новую сетку для остальных товаров --}}
            <div class="catalog-products-grid" id="products-grid-continued-2">
                    @endif
                @endforeach
            </div>
            

            
        </div>
    </section>
    <div class="container"> {{-- Открываем container обратно --}}
@endif

@endsection
