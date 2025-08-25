@extends('layouts.app')

@section('title', $pageTitle ?? 'Каталог категорий')
@section('description', $pageDescription ?? 'Каталог промышленного оборудования - выберите категорию товаров')

@push('structured_data')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $pageTitle ?? 'Каталог категорий',
    'description' => $pageDescription ?? 'Каталог промышленного оборудования - выберите категорию товаров',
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
            {{ $pageTitle ?? 'Каталог категорий' }}
        </h1>
    </div>

    {{-- Основной контент каталога --}}
    <div class="catalog-page__content">
        @if(isset($childCategories) && count($childCategories) > 0)
            {{-- Дочерние категории --}}
            <section class="catalog-page__subcategories">    
                <div class="catalog-categories">
                    @foreach($childCategories as $childCategory)
                        <div class="catalog-categories__item">
                            <a href="{{ url($childCategory->slug) }}" 
                               class="catalog-categories__link">
                                
                                @if($childCategory->image)
                                    <div class="catalog-categories__image">
                                        <img src="{{ $childCategory->image }}" 
                                             alt="{{ $childCategory->name }}"
                                             loading="lazy">
                                    </div>
                                @endif
                                
                                <div class="catalog-categories__content">
                                    <h4 class="catalog-categories__name">{{ $childCategory->name }}</h4>
                                    
                                    @if($childCategory->short_description)
                                        <p class="catalog-categories__description">
                                            {{ $childCategory->short_description }}
                                        </p>
                                    @endif
                                    
                                    @if(isset($childCategory->products_count))
                                        <span class="catalog-categories__count">
                                            {{ $childCategory->products_count }} 
                                            {{ trans_choice('товар|товара|товаров', $childCategory->products_count) }}
                                        </span>
                                    @endif
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(isset($products) && count($products) > 0)
            {{-- Товары в категории --}}
            <section class="catalog-page__products">
                <h3 class="catalog-page__section-title">Товары</h3>
                
                <div class="catalog-products">
                    @foreach($products as $product)
                        <div class="catalog-products__item">
                            <a href="{{ route('product.show', ['slug' => $product->slug]) }}" 
                               class="catalog-products__link">
                                
                                @if($product->image)
                                    <div class="catalog-products__image">
                                        <img src="{{ $product->image }}" 
                                             alt="{{ $product->name }}"
                                             loading="lazy">
                                    </div>
                                @endif
                                
                                <div class="catalog-products__content">
                                    <h4 class="catalog-products__name">{{ $product->name }}</h4>
                                    
                                    @if($product->short_description)
                                        <p class="catalog-products__description">
                                            {{ $product->short_description }}
                                        </p>
                                    @endif
                                    
                                    @if($product->price)
                                        <div class="catalog-products__price">
                                            {{ number_format($product->price, 0, ',', ' ') }} ₽
                                        </div>
                                    @endif
                                </div>
                            </a>
                        </div>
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
                
                <h3 class="catalog-page__empty-title">Категория пуста</h3>
                <p class="catalog-page__empty-description">
                    В данной категории пока нет товаров или подкатегорий.
                </p>
                
                <a href="{{ route('home') }}" class="catalog-page__empty-link">
                    Вернуться на главную
                </a>
            </div>
        @endif
    </div>
</div>
@endsection


