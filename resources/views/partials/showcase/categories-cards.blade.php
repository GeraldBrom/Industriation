@props([
    'mainCategories' => [],
    'ariaLabel' => 'Основные категории товаров',
    'sectionId' => 'categories-section'
])

<!-- DEBUG: Секция карточек категорий - ID: {{ $sectionId }} -->
<section class="categories-section" id="{{ $sectionId }}" role="region" aria-labelledby="categories-title-{{ $sectionId }}">
    <h2 id="categories-title-{{ $sectionId }}" class="categories-section__title">
        {{ $sectionId === 'main-categories-section' ? 'Основные категории товаров' : 'Дополнительные категории' }}
    </h2>
    <div class="categories-section__container">
        <div class="categories-card">
            @php
                // Данные категорий для карточек (можно передавать из контроллера)
                $defaultCategories = $mainCategories ?: [
                    [
                        'link' => '/catalog/sensors-kip',
                        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/2073-category-170x170.webp',
                        'title' => 'Датчик',
                        'categoryType' => 'sensors'
                    ],
                    [
                        'link' => '/catalog/distributors',
                        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/1549-category-170x170.webp',
                        'title' => 'Пневматические распределители',
                        'categoryType' => 'distributors'
                    ],
                    [
                        'link' => '/catalog/air-preparation',
                        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/2259-category-170x170.webp',
                        'title' => 'Подготовка воздуха',
                        'categoryType' => 'air'
                    ],
                    [
                        'link' => '/catalog/tubes',
                        'image' => 'https://industriation.ru/image/cache/catalog/categories-png/2499-category-170x170.webp',
                        'title' => 'Пневмотрубки и пневмошланги',
                        'categoryType' => 'tubes'
                    ]
                ];
                
                // Отладочная информация
                echo "<!-- DEBUG: Отображаем " . count($defaultCategories) . " категорий для секции {$sectionId} -->";
            @endphp
            
            @foreach($defaultCategories as $index => $category)
                @component('components.cards.category-card', [
                    'link' => $category['link'],
                    'image' => $category['image'],
                    'title' => $category['title'],
                    'categoryType' => $category['categoryType']
                ])@endcomponent
            @endforeach
        </div>
    </div>
</section>
<!-- END DEBUG: Секция {{ $sectionId }} -->
