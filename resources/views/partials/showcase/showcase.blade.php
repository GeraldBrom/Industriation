@props([
    'reversed' => false,
    'ariaLabel' => 'Витрина',
    'contentAriaLabel' => 'Основная категория',
    'sliderAriaLabel' => 'Дополнительные категории и акции',
    'categoriesAriaLabel' => 'Навигация по категориям',
    'promoAriaLabel' => 'Рекламные предложения',
    'categoryTitle' => null,
    'categoryImage' => null,
    'categoryLink' => null,
    'categoriesFirst' => [],
    'productsFirst' => [],
    'productsSecond' => []
])

<section class="showcase {{ ($reversed ?? false) ? 'showcase--reversed' : '' }}" role="region" aria-labelledby="showcase-title-{{ ($reversed ?? false) ? '2' : '1' }}">
    <h2 id="showcase-title-{{ ($reversed ?? false) ? '2' : '1' }}" class="showcase__title">
        {{ ($reversed ?? false) ? 'Дополнительные товары' : 'Рекомендуемые товары' }} - {{ $categoryTitle ?? 'Категория' }}
    </h2>
    <div class="showcase__grid">
        <article class="showcase__content" role="article" aria-label="{{ $contentAriaLabel }}">
            @component('components.cards.category-big-card', [
                'variant' => ($reversed ?? false) ? 2 : 1,
                'title' => $categoryTitle ?? 'Пневмоцилиндры',
                'image' => $categoryImage ?? 'https://industriation.ru/image/cache/catalog/categories-png/1135-category-280x280.webp',
                'link'  => $categoryLink ?? '/catalog/cylinders',
            ])@endcomponent
        </article>

        <aside class="showcase__slider" role="complementary" aria-label="{{ $sliderAriaLabel }}">
            @component('partials.showcase.categories-nav', [
                'categories' => $categoriesFirst,
                'ariaLabel' => $categoriesAriaLabel
            ])@endcomponent

            @component('partials.showcase.promo-products', [
                'products' => ($reversed ?? false) ? $productsSecond : $productsFirst,
                'ariaLabel' => $promoAriaLabel,
                'visible' => 4,
                'step' => 4
            ])@endcomponent
        </aside>
    </div>
</section>



