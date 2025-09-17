@props([
    'link' => '',
    'image' => '',
    'title' => '',  
    'categoryType' => '',
    'description' => '',
    'gradientIndex' => null
])

@php
    // Определяем индекс градиента (от 0 до 9)
    $gradientIndex = $gradientIndex ?? (crc32($categoryType) % 10);
@endphp

<a href="{{ $link }}" 
   class="categories-card__block-link" 
   aria-label="Перейти к категории: {{ $title }}"
   itemprop="url">
   
    <article class="categories-card__item categories-card__item--gradient-{{ $gradientIndex }}" 
             style="--gradient-index: {{ $gradientIndex }};"
             itemscope 
             itemtype="https://schema.org/ItemList"
             data-category-type="{{ $categoryType }}"
             data-gradient-index="{{ $gradientIndex }}"
    >
        <h3 class="categories-card__title-text" itemprop="name">{{ $title }}</h3>

        <div class="categories-card__image-container">
            <img src="{{ $image }}" 
                 alt="{{ $title }}"
                 class="categories-card__image"
                 loading="lazy">
        </div>
    </article>
</a>
