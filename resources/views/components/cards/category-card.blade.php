@props([
    'link' => '',
    'image' => '',
    'title' => '',
    'categoryType' => '',
    'description' => ''
])

@php
    // Генерируем описание для категории если не передано
    $categoryDescription = $description ?: "Купить {$title} - широкий ассортимент промышленного оборудования в интернет-магазине Промышленная Автоматизация";
    
    // Определяем популярные ключевые слова для категории
    $categoryKeywords = match($categoryType) {
        'sensors' => 'датчики, сенсоры, КИП, контрольно-измерительные приборы',
        'distributors' => 'пневматические распределители, клапаны, распределительные устройства',
        'air' => 'подготовка воздуха, фильтры, редукторы, лубрикаторы',
        'tubes' => 'пневмотрубки, пневмошланги, воздуховоды, трубопроводы',
        'control' => 'устройства контроля, контроллеры, системы управления',
        'electric' => 'электротехническое оборудование, электроустановки',
        'block' => 'блоки питания, источники питания, БП',
        'cabel' => 'провода, кабели, электропроводка',
        default => 'промышленное оборудование, автоматизация'
    };
@endphp

<article class="categories-card__item categories-card__item--{{ $categoryType }}" 
         role="article" 
         itemscope 
         itemtype="https://schema.org/Product"
         data-category-type="{{ $categoryType }}"
         aria-label="Категория {{ $title }}">
    
    <a href="{{ $link }}" 
       class="categories-card__link" 
       aria-label="Перейти к категории: {{ $title }}"
       itemprop="url">
       
        <h3 class="categories-card__title-text" itemprop="name">{{ $title }}</h3>
        
        <figure class="categories-card__image-container">
            <img class="categories-card__image" 
                 src="{{ $image }}" 
                 alt="Изображение категории {{ $title }}"
                 itemprop="image"
                 loading="lazy"
                 decoding="async"
                 width="170"
                 height="170">
        </figure>
        
        {{-- Скрытые данные для SEO и голосового поиска --}}
        <div class="visually-hidden" aria-hidden="true">
            <span itemprop="description">{{ $categoryDescription }}</span>
            <span itemprop="category">Промышленная автоматизация</span>
            <meta itemprop="keywords" content="{{ $categoryKeywords }}">
            
            {{-- Brand и seller информация --}}
            <span itemprop="brand" itemscope itemtype="https://schema.org/Brand">
                <span itemprop="name">Промышленная Автоматизация</span>
            </span>
            
            {{-- Offers для каталога --}}
            <div itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                <meta itemprop="availability" content="https://schema.org/InStock">
                <meta itemprop="priceCurrency" content="RUB">
                <meta itemprop="url" content="{{ $link }}">
                <div itemprop="seller" itemscope itemtype="https://schema.org/Organization">
                    <span itemprop="name">{{ config('organization.name', 'Промышленная Автоматизация') }}</span>
                </div>
            </div>
            
            {{-- Дополнительные свойства для категории --}}
            <div itemprop="additionalProperty" itemscope itemtype="https://schema.org/PropertyValue">
                <meta itemprop="name" content="Тип категории">
                <meta itemprop="value" content="{{ $categoryType }}">
            </div>
        </div>
    </a>
    
    {{-- JSON-LD Schema для категории --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        '@id' => $link . '#category',
        'name' => $title,
        'description' => $categoryDescription,
        'image' => [$image],
        'category' => 'Промышленная автоматизация',
        'url' => $link,
        'brand' => [
            '@type' => 'Brand',
            'name' => 'Промышленная Автоматизация'
        ],
        'offers' => [
            '@type' => 'Offer',
            'availability' => 'https://schema.org/InStock',
            'priceCurrency' => 'RUB',
            'url' => $link,
            'seller' => [
                '@type' => 'Organization',
                'name' => config('organization.name', 'Промышленная Автоматизация'),
                'url' => config('app.url')
            ]
        ],
        'additionalProperty' => [
            '@type' => 'PropertyValue',
            'name' => 'Категория оборудования',
            'value' => $title
        ],
        'keywords' => $categoryKeywords,
        'isRelatedTo' => [
            '@type' => 'Product',
            'name' => 'Промышленное оборудование'
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
</article>
