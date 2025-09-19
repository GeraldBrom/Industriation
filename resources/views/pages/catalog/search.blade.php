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
                
                <div class="categories-card-grid">
                    @foreach($categories as $index => $category)
                        <x-cards.categories-catalog-card 
                            :link="route('catalog.category', ['slug' => $category->getSlug()->getValue()])"
                            :image="\App\Domain\Products\Domain\Entities\ProductImage::generateCategoryImageUrl($category->getImage())"
                            :title="$category->getName()"
                            :categoryType="'search'"
                            :description="$category->getDescription() ? Str::limit($category->getDescription(), 150) : ''"
                            :gradientIndex="$index % 10"
                        />
                    @endforeach
                </div>
            </section>
        @endif

        @if(isset($products) && $products && (is_countable($products) ? count($products) > 0 : $products->count() > 0))
            {{-- Найденные товары --}}
            <section class="search-page__products">
                <h2 class="search-page__section-title">
                    Товары 
                    <span class="search-page__count">
                        @if(isset($hasMoreResults) && $hasMoreResults)
                            (более {{ number_format($searchLimit ?? 1000, 0, ',', ' ') }})
                        @else
                            ({{ number_format($products->total(), 0, ',', ' ') }})
                        @endif
                    </span>
                </h2>
                
                <div class="catalog-products-grid">
                    @foreach($products as $product)
                        <x-cards.product-card-with-images 
                            :product="$product" 
                            :isArray="is_array($product)" 
                        />
                    @endforeach
                </div>
                
                @if(isset($pagination) && $pagination->hasPages())
                    <div class="search-page__pagination">
                        <nav class="pagination-nav" role="navigation" aria-label="Пагинация результатов поиска">
                            {{-- Кнопка "Предыдущая страница" --}}
                            @if(!$pagination->onFirstPage())
                                <a href="{{ $pagination->appends(request()->query())->previousPageUrl() }}" 
                                   class="pagination-nav__button pagination-nav__button--prev"
                                   rel="prev"
                                   aria-label="Предыдущая страница">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Предыдущая
                                </a>
                            @endif

                            {{-- Номера страниц --}}
                            <div class="pagination-nav__pages">
                                @php
                                    $currentPage = $pagination->currentPage();
                                    $lastPage = $pagination->lastPage();
                                    $start = max(1, $currentPage - 2);
                                    $end = min($lastPage, $currentPage + 2);
                                    
                                    // Показать первую страницу если не входит в диапазон
                                    if ($start > 1) {
                                        $showFirstPage = true;
                                        $showFirstDots = $start > 2;
                                    } else {
                                        $showFirstPage = false;
                                        $showFirstDots = false;
                                    }
                                    
                                    // Показать последнюю страницу если не входит в диапазон
                                    if ($end < $lastPage) {
                                        $showLastPage = true;
                                        $showLastDots = $end < $lastPage - 1;
                                    } else {
                                        $showLastPage = false;
                                        $showLastDots = false;
                                    }
                                @endphp

                                {{-- Первая страница --}}
                                @if($showFirstPage)
                                    @if($currentPage == 1)
                                        <span class="pagination-nav__page pagination-nav__page--current" aria-current="page">1</span>
                                    @else
                                        <a href="{{ $pagination->appends(request()->query())->url(1) }}" 
                                           class="pagination-nav__page"
                                           aria-label="Страница 1">1</a>
                                    @endif
                                    
                                    @if($showFirstDots)
                                        <span class="pagination-nav__dots">...</span>
                                    @endif
                                @endif

                                {{-- Страницы в диапазоне --}}
                                @for($page = $start; $page <= $end; $page++)
                                    @if($page == $currentPage)
                                        <span class="pagination-nav__page pagination-nav__page--current" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $pagination->appends(request()->query())->url($page) }}" 
                                           class="pagination-nav__page"
                                           aria-label="Страница {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endfor

                                {{-- Последняя страница --}}
                                @if($showLastPage)
                                    @if($showLastDots)
                                        <span class="pagination-nav__dots">...</span>
                                    @endif
                                    
                                    @if($currentPage == $lastPage)
                                        <span class="pagination-nav__page pagination-nav__page--current" aria-current="page">{{ $lastPage }}</span>
                                    @else
                                        <a href="{{ $pagination->appends(request()->query())->url($lastPage) }}" 
                                           class="pagination-nav__page"
                                           aria-label="Страница {{ $lastPage }}">{{ $lastPage }}</a>
                                    @endif
                                @endif
                            </div>

                            {{-- Кнопка "Следующая страница" --}}
                            @if($pagination->hasMorePages())
                                <a href="{{ $pagination->appends(request()->query())->nextPageUrl() }}" 
                                   class="pagination-nav__button pagination-nav__button--next"
                                   rel="next"
                                   aria-label="Следующая страница">
                                    Следующая
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            @endif
                        </nav>

                        {{-- Информация о текущих результатах --}}
                        <div class="pagination-info">
                            <span class="pagination-info__text">
                                Показано {{ $pagination->firstItem() }}-{{ $pagination->lastItem() }} 
                                из 
                                @if(isset($hasMoreResults) && $hasMoreResults)
                                    более {{ number_format($searchLimit ?? 1000, 0, ',', ' ') }} результатов
                                @else
                                    {{ number_format($pagination->total(), 0, ',', ' ') }} результатов
                                @endif
                            </span>
                        </div>
                    </div>
                @endif
            </section>
        @endif

        @if((!isset($categories) || count($categories) === 0) && (!isset($products) || !$products || (is_countable($products) ? count($products) === 0 : $products->count() === 0)) && isset($query) && $query)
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


