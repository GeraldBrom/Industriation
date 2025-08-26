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
                            :link="url($childCategory->slug)"
                            :image="$childCategory->image ?? asset('assets/images/category-placeholder.jpg')"
                            :title="$childCategory->name"
                            :categoryType="$childCategory->type ?? 'default'"
                            :description="$childCategory->short_description ?? ''"
                            :productsCount="$childCategory->products_count ?? 0"
                            :gradientIndex="$index % 10"
                        />
                    @endforeach
                </div>
            </section>
        @endif

        @if(isset($products) && count($products) > 0)
            {{-- Товары в категории --}}
            <section class="catalog-page__products">
                <h3 class="catalog-page__section-title">Товары</h3>
                
                <div class="catalog-products-grid">
                    @foreach($products as $product)
                        <x-cards.product-card 
                            :id="$product->id"
                            :sku="$product->sku"
                            :name="$product->name"
                            :price="$product->price ?? 0"
                            :unit="'шт.'"
                            :image="$product->main_image ?? asset('assets/images/product-placeholder.jpg')"
                            :stock="$product->quantity ?? 0"
                            :showStatus="true"
                            :delivery_info="$product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : ''"
                            :slug="$product->sku"
                        />
                    @endforeach
                </div>
                
                @if(isset($pagination))
                    <div class="catalog-page__pagination">
                        {{ $pagination->links() }}
                    </div>
                @endif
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
@endsection
