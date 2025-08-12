@props([
    'categories' => [],
    'ariaLabel' => 'Навигация по категориям'
])

<nav class="showcase__categories-nav" aria-label="{{ $ariaLabel }}">
    @php
        // Дефолтные категории, если не переданы из контроллера
        $defaultCategories = $categories ?: [
            ['title' => 'Пневматические цилиндры по ISO 15552', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-15552/'],
            ['title' => 'Пневмоцилиндры одностороннего действия', 'link' => 'https://industriation.ru/c1135/odnostoronnie/'],
            ['title' => 'Пневмоцилиндры двустороннего действия', 'link' => 'https://industriation.ru/c1135/dvustoronnie/'],
            ['title' => 'Цилиндр по ISO 21287', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-21287/'],
            ['title' => 'Пневматические цилиндры по ISO 6431', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-6431/'],
            ['title' => 'Пневматические цилиндры по ISO 6432', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-6432/'],
            ['title' => 'Пневмоцилиндры диаметром 80 мм', 'link' => 'https://industriation.ru/c1135/diametr-porshnya-80-mm/']
        ];
        $categoriesDuplicated = array_merge($defaultCategories, $defaultCategories);
    @endphp
    
    <div data-vue-component="SliderCategories">
        <div class="slider-categories">
            <div class="slider-categories__container">
                <div class="slider-categories__content" role="list">
                    @foreach($categoriesDuplicated as $cat)
                        <div class="slider-categories__item" role="listitem">
                            <a href="{{ $cat['link'] }}" class="slider-categories__link">{{ $cat['title'] }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</nav>
