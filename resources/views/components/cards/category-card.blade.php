@props([
    'link' => '',
    'image' => '',
    'title' => '',
    'categoryType' => ''
])

<article class="categories-card__item categories-card__item--{{ $categoryType }}" role="article">
    <a href="{{ $link }}" class="categories-card__link" aria-label="Перейти к категории: {{ $title }}">
        <h3 class="categories-card__title-text">{{ $title }}</h3>
        <figure class="categories-card__image-container">
            <img class="categories-card__image" src="{{ $image }}" alt="Изображение категории {{ $title }}">
        </figure>
    </a>
</article>
