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

        @if(isset($products) && count($products) > 0)
            {{-- Товары в категории --}}
            <section class="catalog-page__products">

                <div class="catalog-products-grid" id="products-grid" 
                     data-has-more-pages="{{ isset($products) && count($products) >= 40 ? 'true' : 'false' }}">
                    @foreach($products as $product)
                        <x-cards.product-card 
                            :id="$product->id"
                            :sku="$product->sku"
                            :name="$product->name"
                            :price="$product->price ?? 0"
                            :unit="'шт.'"
                            :image="\App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product->main_image)"
                            :stock="$product->quantity ?? 0"
                            :showStatus="true"
                            :delivery_info="$product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : ''"
                            :slug="$product->sku"
                        />
                    @endforeach
                </div>
                
                {{-- Индикатор загрузки --}}
                <div class="catalog-page__loading" id="loading-indicator" style="display: none;">
                    <div class="loading-spinner">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 2V6M12 18V22M4.93 4.93L7.76 7.76M16.24 16.24L19.07 19.07M2 12H6M18 12H22M4.93 19.07L7.76 16.24M16.24 7.76L19.07 4.93" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Загружаем товары...</span>
                    </div>
                </div>
            </section>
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
                    В данном разделе каталога пока нет товаров или подкатегорий.
                </p>
                
                <a href="{{ route('home') }}" class="catalog-page__empty-link">
                    Вернуться на главную
                </a>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/catalog-pagination.js') }}"></script>

{{-- CatalogFloatingPanel автоматически инициализируется через Vue ModalInitializer --}}
{{-- Парящая панель отображается только при наличии товаров на странице каталога --}}

@endpush

@endsection
