@props([
    'link' => '',
    'image' => '',
    'title' => '',  
    'categoryType' => '',
    'description' => '',
    'productsCount' => 0,
    'gradientIndex' => null
])

@php
    // Определяем индекс градиента (от 0 до 9)
    $gradientIndex = $gradientIndex ?? (crc32($categoryType) % 10);
@endphp

<article class="categories-card__item categories-card__item--gradient-{{ $gradientIndex }}" 
         style="--gradient-index: {{ $gradientIndex }};"
         itemscope 
         itemtype="https://schema.org/ItemList"
         data-category-type="{{ $categoryType }}"
         data-gradient-index="{{ $gradientIndex }}"
>

    <a href="{{ $link }}" 
       class="categories-card__link" 
       aria-label="Перейти к категории: {{ $title }}"
       itemprop="url">

        <h3 class="categories-card__title-text" itemprop="name">{{ $title }}</h3>

        <div class="categories-card__image-container">
            <img src="{{ $image }}" 
                 alt="{{ $title }}"
                 class="categories-card__image"
                 loading="lazy">
        </div>

        <div class="categories-card__content">
            <p class="categories-card__description" itemprop="description">{{ $description }}</p>

            @if($productsCount > 0)
        
            <span class="categories-card__count">
                <img src="{{ asset('assets/icons/Arrow.svg') }}" 
                     alt="Стрелка" 
                     class="categories-card__count-icon">
                <span class="categories-card__count-text">
                    {{ $productsCount }} 
                    {{ trans_choice('товар|товара|товаров', $productsCount) }}
                </span>
            </span>
        @endif

        </div>

    </a>
</article>
