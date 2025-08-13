@extends('layouts.app')

@section('title', 'Интернет-магазин промышленного оборудования | Промышленная Автоматизация')

@section('content')
    <!-- Основная витрина -->
    @component('partials.showcase.showcase', [
        'reversed' => false,
        'ariaLabel' => 'Главная витрина',
        'categoryTitle' => 'Пневмоцилиндры',
        'categoryImage' => 'https://industriation.ru/image/cache/catalog/categories-png/1135-category-280x280.webp',
        'categoryLink' => '/catalog/cylinders',
        'categoriesFirst' => [
            ['title' => 'Пневматические цилиндры по ISO 15552', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-15552/'],
            ['title' => 'Пневмоцилиндры одностороннего действия', 'link' => 'https://industriation.ru/c1135/odnostoronnie/'],
            ['title' => 'Пневмоцилиндры двустороннего действия', 'link' => 'https://industriation.ru/c1135/dvustoronnie/'],
            ['title' => 'Цилиндр по ISO 21287', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-21287/'],
            ['title' => 'Пневматические цилиндры по ISO 6431', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-6431/'],
            ['title' => 'Пневматические цилиндры по ISO 6432', 'link' => 'https://industriation.ru/c1135/tsilindr-po-iso-6432/'],
            ['title' => 'Пневмоцилиндры диаметром 80 мм', 'link' => 'https://industriation.ru/c1135/diametr-porshnya-80-mm/']
        ],
        'productsFirst' => [
            ['id' => 1, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3', 'price' => '14 392 ₽', 'code' => '1021104', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/dnt-32-40-s-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 2, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-40-160-PPV-A', 'price' => '16 204 ₽', 'code' => '1040815', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 3, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-80-200-PPV-A', 'price' => '29 911 ₽', 'code' => '1041116', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 4, 'title' => 'Ремкомплект Festo DSBC/G-63', 'price' => '12 293 ₽', 'code' => '753091', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products/753091-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт'],
            ['id' => 5, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-200-PPVA-N3', 'price' => '10 354 ₽', 'code' => '1366955', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100123964-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 6, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-10-I-P-A', 'price' => '3 724 ₽', 'code' => '536279', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100124268-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
            ['id' => 7, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-80-P-A', 'price' => '3 284 ₽', 'code' => '19211', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157374-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 18 недель'],
            ['id' => 8, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-400-PPVA-N3', 'price' => '11 556 ₽', 'code' => '1366958', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100123971-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
            ['id' => 9, 'title' => 'Круглый пневмоцилиндр Festo DSNU-16-10-P-A', 'price' => '2 919 ₽', 'code' => '19198', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157034-210x210.webp', 'stock' => 2, 'delivery' => 'На складе 2 шт'],
            ['id' => 10, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-25-A-P-A', 'price' => '4 041 ₽', 'code' => '536272', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100124273-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
            ['id' => 11, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-40-P-A', 'price' => '3 223 ₽', 'code' => '19209', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100157334-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
            ['id' => 12, 'title' => 'Круглый пневмоцилиндр Festo ESNU-40-25-P-A', 'price' => '6 266 ₽', 'code' => '196380', 'img' => 'https://industriation.ru/image/cache/catalog/festo-products2/D15000100119441-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт']
        ]
    ])@endcomponent

    <!-- Первая секция карточек категорий -->
    @component('partials.showcase.categories-cards', [
        'sectionId' => 'main-categories-section',
        'ariaLabel' => 'Основные категории товаров',
        'mainCategories' => [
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
        ]
    ])@endcomponent

    <!-- Обратная витрина (пример переиспользования) -->
    @component('partials.showcase.showcase', [
        'reversed' => true,
        'ariaLabel' => 'Дополнительная витрина',
        'categoryTitle' => 'Пневматические фитинги и штуцеры',
        'categoryImage' => 'https://industriation.ru/image/cache/catalog/categories-png/4512-category-280x280.webp',
        'categoryLink' => '/catalog/fittings',
        'categoriesFirst' => [
            ['title' => 'Коллектор', 'link' => 'https://industriation.ru/c4512/pnevmo-kollektor/'],
            ['title' => 'Пневматические втулки', 'link' => 'https://industriation.ru/c4512/pnevmo-vtulka/'],
            ['title' => 'Переходник пневматический', 'link' => 'https://industriation.ru/c4512/pnevmo-perehodnik/'],
            ['title' => 'Удлинитель пневматический', 'link' => 'https://industriation.ru/c4512/pnevmo-udlinitel/'],
            ['title' => 'Пневматические муфты', 'link' => 'https://industriation.ru/c4512/pnevmo-mufta/'],
            ['title' => 'Пневматические заглушки', 'link' => 'https://industriation.ru/c4512/pnevmo-zaglushka/'],
            ['title' => 'Фитинги угловые пневматические', 'link' => 'https://industriation.ru/c4512/pnevmofitingi-uglovye/'],
            ['title' => 'Фитинги прямые пневматические', 'link' => 'https://industriation.ru/c4512/pnevmofitingi-pryamye/'],
            ['title' => 'Пневматические тройники', 'link' => 'https://industriation.ru/c4512/pnevmo-trojnik/'],
            ['title' => 'Фитинги с обратным клапаном', 'link' => 'https://industriation.ru/c4512/s-obratnym-klapanom/'],
            ['title' => 'Штуцеры пневматические', 'link' => 'https://industriation.ru/c4512/shtucery-pnevmaticheskie/'],
            ['title' => 'Фитинги для тормозных систем', 'link' => 'https://industriation.ru/c4512/dlja-tormoznyh-sistem/']
        ],
        'productsSecond' => [
            ['id' => 13, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/8-8', 'price' => '169 ₽', 'code' => '200156', 'img' => 'https://industriation.ru/image/cache/catalog/xcpc-products/XPC-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 14, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-8', 'price' => '167 ₽', 'code' => '210155', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36540-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 15, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-6', 'price' => '148 ₽', 'code' => '210144', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36539-210x210.webp', 'stock' => 551, 'delivery' => 'На складе 551 шт'],
            ['id' => 16, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/4-8', 'price' => '165 ₽', 'code' => '200266', 'img' => 'https://industriation.ru/image/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 17, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/8-6', 'price' => '118 ₽', 'code' => '200255', 'img' => 'https://industriation.ru/image/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 18, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/4-8', 'price' => '190 ₽', 'code' => '200166', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36629E-210x210.webp', 'stock' => 4, 'delivery' => 'На складе 4 шт'],
            ['id' => 19, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/2-12', 'price' => '300 ₽', 'code' => '200288', 'img' => 'https://industriation.ru/image/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 20, 'title' => 'Тройник цанговый прямой Naval Pneumatics QST-12', 'price' => '342 ₽', 'code' => '211077', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc_36567-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт'],
            ['id' => 21, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-10', 'price' => '218 ₽', 'code' => '210166', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36541-210x210.webp', 'stock' => 265, 'delivery' => 'На складе 265 шт'],
            ['id' => 22, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/8-6', 'price' => '144 ₽', 'code' => '200155', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36623E-210x210.webp', 'stock' => 441, 'delivery' => 'На складе 441 шт'],
            ['id' => 23, 'title' => 'Штуцер цанговый Naval Pneumatics CRQS-G1/4-8', 'price' => '1 412 ₽', 'code' => '221115', 'img' => 'https://industriation.ru/image/cache/catalog/xcpc-products/xcpc-xmpcs-210x210.webp', 'stock' => 52, 'delivery' => 'На складе 52 шт'],
            ['id' => 24, 'title' => 'Муфта цанговая переходная Naval Pneumatics QS-8-6', 'price' => '168 ₽', 'code' => '210154', 'img' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/nc36547-210x210.webp', 'stock' => 880, 'delivery' => 'На складе 880 шт']
        ]
    ])@endcomponent

    <!-- Вторая секция карточек категорий -->
    @component('partials.showcase.categories-cards', [
        'sectionId' => 'secondary-categories-section',
        'ariaLabel' => 'Дополнительные категории товаров',
        'mainCategories' => [
            [
                'link' => '/catalog/sensors-kip/control-devices',
                'image' => 'https://industriation.ru/image/cache/catalog/categories-png/5226-category-170x170.webp',
                'title' => 'Устройства контроля',
                'categoryType' => 'control'
            ],
            [
                'link' => '/catalog/sensors-kip/electrical-equipment',
                'image' => 'https://industriation.ru/image/cache/catalog/brand-category/new/5222-category-170x170.webp',
                'title' => 'Электротехническое оборудование',
                'categoryType' => 'electric'
            ],
            [
                'link' => '/catalog/sensors-kip/power-supplies',
                'image' => 'https://industriation.ru/image/cache/catalog/categories-png/5215-category-170x170.webp',
                'title' => 'Блоки питания',
                'categoryType' => 'block'
            ],
            [
                'link' => '/catalog/sensors-kip/wires-cables',
                'image' => 'https://industriation.ru/image/cache/catalog/categories-png/2754-category-170x170.webp',
                'title' => 'Провода и кабели',
                'categoryType' => 'cabel'
            ]
        ]
    ])@endcomponent

    @include('components.sections.request-section')
    
    @include('components.sections.advantages-section')
@endsection
