@props([
    'products' => [],
    'ariaLabel' => 'Рекламные предложения',
    'visible' => 4,
    'step' => 4
])

@php
$categoryName = $ariaLabel === 'Рекламные предложения' ? 'Рекомендуемые товары' : 'Популярные товары';
@endphp

<div class="showcase__promo" aria-label="{{ $ariaLabel }}" itemscope itemtype="https://schema.org/ItemList">
    <meta itemprop="name" content="{{ $categoryName }}">
    <meta itemprop="description" content="Список товаров категории {{ $categoryName }}">
    <div data-vue-component="SliderProducts" 
         data-visible="{{ $visible }}" 
         data-step="{{ $step }}"
         data-slider-id="slider-{{ uniqid() }}">
        <div class="slider-card">
            <div class="slider-card__container">
                <button class="slider-card__btn slider-card__btn--prev" type="button" aria-label="Предыдущие товары">&#8249;</button>
                <div class="slider-card__viewport">
                    <div class="slider-card__items" role="list">
                        @php
                            $defaultProducts = $products ?: [
                                ['id' => 1, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3', 'price' => '14 392 ₽', 'code' => '1021104', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/dnt-32-40-s-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
                                ['id' => 2, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-40-160-PPV-A', 'price' => '16 204 ₽', 'code' => '1040815', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
                                ['id' => 3, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-80-200-PPV-A', 'price' => '29 911 ₽', 'code' => '1041116', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
                                ['id' => 4, 'title' => 'Ремкомплект Festo DSBC/G-63', 'price' => '12 293 ₽', 'code' => '753091', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products/753091-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт'],
                                ['id' => 5, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-200-PPVA-N3', 'price' => '10 354 ₽', 'code' => '1366955', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100123964-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
                                ['id' => 6, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-10-I-P-A', 'price' => '3 724 ₽', 'code' => '536279', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100124268-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
                                ['id' => 7, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-80-P-A', 'price' => '3 284 ₽', 'code' => '19211', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157374-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 18 недель'],
                                ['id' => 8, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-400-PPVA-N3', 'price' => '11 556 ₽', 'code' => '1366958', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100123971-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
                                ['id' => 9, 'title' => 'Круглый пневмоцилиндр Festo DSNU-16-10-P-A', 'price' => '2 919 ₽', 'code' => '19198', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157034-210x210.webp', 'stock' => 2, 'delivery' => 'На складе 2 шт'],
                                ['id' => 10, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-25-A-P-A', 'price' => '4 041 ₽', 'code' => '536272', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100124273-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
                                ['id' => 11, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-40-P-A', 'price' => '3 223 ₽', 'code' => '19209', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157334-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
                                ['id' => 12, 'title' => 'Круглый пневмоцилиндр Festo ESNU-40-25-P-A', 'price' => '6 266 ₽', 'code' => '196380', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100119441-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт']
                            ];
                            $currentProducts = $products ?: $defaultProducts;
                        @endphp
                        
                        @foreach($currentProducts as $p)
                            @component('components.cards.product-card', [
                                'id' => $p['id'] ?? 0,
                                'sku' => $p['code'] ?? '',
                                'slug' => $p['slug'] ?? null,
                                'name' => $p['title'] ?? '',
                                'price' => isset($p['price']) ? (is_numeric($p['price']) ? $p['price'] : preg_replace('/[^\d]/', '', $p['price'])) : 0,
                                'unit' => 'шт.',
                                'image' => $p['img'] ?? '',
                                'stock' => $p['stock'] ?? 0,
                                'showStatus' => true,
                                'delivery_info' => $p['delivery'] ?? '',
                                'isListItem' => false
                            ])@endcomponent
                        @endforeach
                    </div>
                </div>
                <button class="slider-card__btn slider-card__btn--next" type="button" aria-label="Следующие товары">&#8250;</button>
            </div>
        </div>
    </div>
</div>
