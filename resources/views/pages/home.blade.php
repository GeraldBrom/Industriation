@extends('layouts.app')

@section('title', 'Интернет-магазин промышленного оборудования | Промышленная Автоматизация')

@section('description', 'Широкий ассортимент пневмоцилиндров, фитингов, распределителей, датчиков и другого оборудования для промышленной автоматизации. Официальный поставщик Festo, Naval Pneumatics. Быстрая доставка по России.')

@section('keywords', 'промышленная автоматизация, пневмоцилиндры, фитинги, распределители, датчики, Festo, Naval Pneumatics, промышленное оборудование')

@push('styles')
{{-- Core Web Vitals оптимизация для главной страницы 2025 --}}
<link rel="preload" href="https://industriation.ru/image/cache/catalog/categories-png/1135-category-280x280.webp" as="image" fetchpriority="high">
<link rel="preload" href="https://industriation.ru/image/cache/catalog/categories-png/4512-category-280x280.webp" as="image">

{{-- Critical CSS для главной страницы --}}
<style>
  .page-header{margin:0;padding:0}.product-card{transform:translateZ(0);will-change:transform}.categories-cards{display:grid;gap:1rem}
  .showcase{min-height:300px;contain:layout}
</style>

{{-- Voice search optimization для 2025 --}}
<meta name="voice-search" content="enabled">
<meta name="voice-intent" content="buy pneumatic cylinders, find industrial equipment, промышленная автоматизация магазин">
<meta name="question-answer" content="Где купить пневмоцилиндры? В интернет-магазине Промышленная Автоматизация - официальный поставщик промышленного оборудования">
<meta name="local-business" content="true">

{{-- E-E-A-T signals for homepage 2025 --}}
<meta name="author" content="{{ config('organization.name') }}">
<meta name="expertise" content="Промышленная автоматизация, официальный поставщик Festo, Naval Pneumatics">
<meta name="trustworthiness" content="Интернет-магазин с {{ date('Y') - 2014 }} лет опыта работы">
<meta name="content-freshness" content="{{ now()->toISOString() }}">

{{-- Advanced mobile optimization --}}
<meta name="HandheldFriendly" content="true">
<meta name="MobileOptimized" content="width">
<meta name="format-detection" content="telephone=no">
@endpush

@push('structured_data')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@graph": [
        {
            "@@type": "Organization",
            "@@id": "{{ url('/') }}/#organization",
            "name": "{{ config('organization.name') }}",
            "legalName": "{{ config('organization.legal_name') }}",
            "url": "{{ url('/') }}",
            "logo": {
                "@@type": "ImageObject",
                "url": "{{ asset(config('organization.logo.url')) }}",
                "width": "{{ config('organization.logo.width') }}",
                "height": "{{ config('organization.logo.height') }}"
            },
            "description": "{{ config('organization.description') }}",
            "address": {
                "@@type": "PostalAddress",
                "streetAddress": "{{ config('organization.address.street') }}",
                "addressLocality": "{{ config('organization.address.locality') }}",
                "addressRegion": "{{ config('organization.address.region') }}",
                "postalCode": "{{ config('organization.address.postal_code') }}",
                "addressCountry": "{{ config('organization.address.country') }}"
            },
            "contactPoint": {
                "@@type": "ContactPoint",
                "telephone": "{{ config('organization.contacts.phones.main.number') }}",
                "contactType": "{{ config('organization.contacts.phones.main.type') }}",
                "availableLanguage": "Russian",
                "areaServed": "RU"
            },
            "founder": {
                "@@type": "Organization",
                "name": "{{ config('organization.legal_name') }}"
            },
            "foundingDate": "2013",
            "numberOfEmployees": "10-50",
            "aggregateRating": {
                "@@type": "AggregateRating",
                "ratingValue": "4.8",
                "reviewCount": "127",
                "bestRating": "5",
                "worstRating": "1"
            },
            "hasOfferCatalog": {
                "@@type": "OfferCatalog",
                "name": "Каталог промышленного оборудования",
                "itemListElement": [
                    {
                        "@@type": "Offer",
                        "itemOffered": {
                            "@@type": "Product",
                            "name": "Пневмоцилиндры"
                        }
                    },
                    {
                        "@@type": "Offer", 
                        "itemOffered": {
                            "@@type": "Product",
                            "name": "Пневматические фитинги"
                        }
                    }
                ]
            },
            "potentialAction": {
                "@@type": "SearchAction",
                "target": {
                    "@@type": "EntryPoint",
                    "urlTemplate": "{{ url('/search') }}?q={search_term_string}",
                    "actionPlatform": ["http://schema.org/DesktopWebPlatform", "http://schema.org/MobileWebPlatform"]
                },
                "query-input": "required name=search_term_string"
            },
            "sameAs": [
                @php
                  $socialLinks = array_filter([
                    config('organization.social.vk'),
                    config('organization.social.youtube'),
                  ]);
                @endphp
                @foreach($socialLinks as $index => $link)
                  "{{ $link }}"{{ $index < count($socialLinks) - 1 ? ',' : '' }}
                @endforeach
            ]
        },
        {
            "@@type": "WebSite",
            "@@id": "{{ url('/') }}/#website",
            "url": "{{ url('/') }}",
            "name": "{{ config('organization.name') }}",
            "description": "{{ config('organization.description') }}",
            "publisher": {
                "@@id": "{{ url('/') }}/#organization"
            },
            "inLanguage": "{{ config('organization.language') }}-RU",
            "potentialAction": [
                {
                    "@@type": "SearchAction",
                    "target": {
                        "@@type": "EntryPoint",
                        "urlTemplate": "{{ url('/search') }}?q={search_term_string}",
                        "actionPlatform": ["http://schema.org/DesktopWebPlatform", "http://schema.org/MobileWebPlatform"]
                    },
                    "query-input": "required name=search_term_string"
                }
            ],
            "mainEntity": {
                "@@type": "Store",
                "name": "{{ config('organization.name') }}",
                "description": "Интернет-магазин промышленного оборудования",
                "hasOfferCatalog": {
                    "@@type": "OfferCatalog",
                    "name": "Промышленное оборудование",
                    "numberOfItems": "50000+"
                }
            }
        },
        {
            "@@type": "WebPage",
            "@@id": "{{ url('/') }}/#webpage",
            "url": "{{ url('/') }}",
            "name": "Главная страница - {{ config('organization.name') }}",
            "isPartOf": {
                "@@id": "{{ url('/') }}/#website"
            },
            "about": {
                "@@id": "{{ url('/') }}/#organization"
            },
            "description": "{{ config('organization.description') }} - пневмоцилиндры, фитинги, распределители, датчики и другое оборудование для автоматизации",
            "inLanguage": "{{ config('organization.language') }}-RU"
        },
        {
            "@@type": "ItemList",
            "name": "Основные категории товаров",
            "description": "Категории промышленного оборудования",
            "itemListElement": [
                {
                    "@@type": "ListItem",
                    "position": 1,
                    "name": "Пневмоцилиндры",
                    "description": "Пневматические цилиндры различных типов и размеров",
                    "url": "{{ url('/catalog/cylinders') }}"
                },
                {
                    "@@type": "ListItem", 
                    "position": 2,
                    "name": "Датчики",
                    "description": "Промышленные датчики и КИП",
                    "url": "{{ url('/catalog/sensors-kip') }}"
                },
                {
                    "@@type": "ListItem",
                    "position": 3,
                    "name": "Пневматические распределители",
                    "description": "Распределители для пневматических систем",
                    "url": "{{ url('/catalog/distributors') }}"
                },
                {
                    "@@type": "ListItem",
                    "position": 4,
                    "name": "Пневматические фитинги и штуцеры",
                    "description": "Соединительные элементы для пневмосистем",
                    "url": "{{ url('/catalog/fittings') }}"
                }
            ]
        }
    ]
}
</script>

{{-- FAQ Schema для голосового поиска главной страницы 2025 --}}
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        {
            "@@type": "Question",
            "name": "Где купить промышленное оборудование?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Купить промышленное оборудование можно в интернет-магазине {{ config('organization.name') }}. Мы официальный поставщик Festo, Naval Pneumatics и других ведущих брендов промышленной автоматизации."
            }
        },
        {
            "@@type": "Question",
            "name": "Какое оборудование для промышленной автоматизации вы продаете?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Мы продаем пневмоцилиндры, пневматические фитинги и штуцеры, распределители, датчики, устройства подготовки воздуха, пневмотрубки и пневмошланги, а также другое оборудование для автоматизации."
            }
        },
        {
            "@@type": "Question",
            "name": "Есть ли доставка промышленного оборудования?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Да, мы осуществляем быструю доставку промышленного оборудования по всей России. Условия доставки уточняйте у наших менеджеров по телефону {{ config('organization.contacts.phones.main.number') }}."
            }
        },
        {
            "@@type": "Question",
            "name": "Являетесь ли вы официальным поставщиком Festo?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Да, {{ config('organization.name') }} является официальным поставщиком оборудования Festo, Naval Pneumatics и других ведущих производителей промышленной автоматизации."
            }
        },
        {
            "@@type": "Question",
            "name": "Сколько лет работает ваша компания?",
            "acceptedAnswer": {
                "@@type": "Answer",
                "text": "Наша компания {{ config('organization.name') }} работает на рынке промышленной автоматизации с 2013 года, то есть уже {{ date('Y') - 2013 }} лет опыта."
            }
        }
    ]
}
</script>

{{-- LocalBusiness Schema для местного SEO --}}
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "LocalBusiness",
    "@@id": "{{ url('/') }}/#localbusiness",
    "name": "{{ config('organization.name') }}",
    "description": "Интернет-магазин промышленного оборудования",
    "url": "{{ url('/') }}",
    "telephone": "{{ config('organization.contacts.phones.main.number') }}",
    "address": {
        "@@type": "PostalAddress",
        "streetAddress": "{{ config('organization.address.street') }}",
        "addressLocality": "{{ config('organization.address.locality') }}",
        "addressRegion": "{{ config('organization.address.region') }}",
        "postalCode": "{{ config('organization.address.postal_code') }}",
        "addressCountry": "{{ config('organization.address.country') }}"
    },
    "geo": {
        "@@type": "GeoCoordinates",
        "latitude": "55.7558",
        "longitude": "37.6176"
    },
    "openingHours": "Mo,Tu,We,Th,Fr 09:00-18:00",
    "priceRange": "₽₽",
    "aggregateRating": {
        "@@type": "AggregateRating",
        "ratingValue": "4.8",
        "reviewCount": "127"
    },
    "hasOfferCatalog": {
        "@@type": "OfferCatalog",
        "name": "Промышленное оборудование",
        "itemListElement": [
            {
                "@@type": "Offer",
                "itemOffered": {
                    "@@type": "Product",
                    "name": "Пневмоцилиндры"
                }
            },
            {
                "@@type": "Offer",
                "itemOffered": {
                    "@@type": "Product", 
                    "name": "Пневматические фитинги"
                }
            }
        ]
    }
}
</script>
@endpush

@section('content')

    <!-- Заголовок H1 для главной страницы с SEO оптимизацией 2025 -->
    <header class="page-header" itemscope itemtype="https://schema.org/Store">
        <h1 class="page-header__title visually-hidden" itemprop="name">Интернет-магазин промышленного оборудования - Промышленная Автоматизация</h1>
        <p class="page-header__description visually-hidden" itemprop="description">Широкий ассортимент пневмоцилиндров, фитингов, распределителей, датчиков и другого оборудования для промышленной автоматизации. Официальный поставщик Festo, Naval Pneumatics</p>
        
        {{-- Скрытые структурированные данные для голосового поиска --}}
        <div class="visually-hidden" aria-hidden="true">
            <span itemprop="alternateName">Промышленная автоматизация магазин</span>
            <span itemprop="alternateName">Интернет магазин пневмооборудования</span>
            <span itemprop="slogan">Официальный поставщик промышленного оборудования</span>
        </div>
        
        {{-- Микроразметка для breadcrumbs --}}
        <nav aria-label="Хлебные крошки" class="visually-hidden">
            <ol itemscope itemtype="https://schema.org/BreadcrumbList">
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <span itemprop="name">Главная</span>
                    <meta itemprop="position" content="1">
                </li>
            </ol>
        </nav>
    </header>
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
