@php
    $variant = $variant ?? 1;
    $defaults1 = [
        'title' => 'Пневмоцилиндры',
        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/1135-category-280x280.webp',
        'link'  => ''
    ];
    $defaults2 = [
        'title' => 'Пневматические фитинги и штуцеры',
        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/4512-category-280x280.webp',
        'link'  => ''
    ];
    $defaults = $variant === 2 ? $defaults2 : $defaults1;
    $title = $title ?? $defaults['title'];
    $image = $image ?? $defaults['image'];
    $link = $link ?? $defaults['link'];
@endphp

<article class="category-big-card">
    <a href="{{ $link ?: '#' }}" class="category-big-card__link" aria-label="{{ $title }}">
        <h2 class="category-big-card__title">{{ $title }}</h2>
        <div class="category-big-card__image">
            <img src="{{ $image }}" alt="{{ $title }}" class="category-big-card__image-img" loading="lazy">
        </div>
    </a>
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $title,
        'url' => $link ?: url()->current(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
</article>


