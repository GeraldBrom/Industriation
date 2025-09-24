@extends('layouts.app')

@section('title', 'Интернет-магазин промышленного оборудования | Промышленная Автоматизация')

@section('description', 'Широкий ассортимент пневмоцилиндров, фитингов, распределителей, датчиков и другого оборудования для промышленной автоматизации. Официальный поставщик Festo, Naval Pneumatics. Быстрая доставка по России.')

@section('keywords', 'промышленная автоматизация, пневмоцилиндры, фитинги, распределители, датчики, Festo, Naval Pneumatics, промышленное оборудование')

@push('styles')
{{-- Core Web Vitals оптимизация для главной страницы 2025 --}}
<link rel="preload" href="https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/1135-category-280x280.webp" as="image" fetchpriority="high">
<link rel="preload" href="https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/4512-category-280x280.webp" as="image">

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
        'categoryImage' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/1135-category-280x280.webp',
        'categoryLink' => '/pnevmotsilindry',
        'productsFirst' => [
            ['id' => 191822, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3', 'price' => '11 993 ₽', 'code' => '1021104', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/dnt-32-40-s-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 191819, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-40-160-PPV-A', 'price' => '13 503 ₽', 'code' => '1040815', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 191820, 'title' => 'Стандартный пневмоцилиндр Naval Pneumatics DNC-80-200-PPV-A', 'price' => '24 926 ₽', 'code' => '1041116', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/naval-comressors-dnc-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 302876, 'title' => 'Ремкомплект Festo DSBC/G-63', 'price' => 'Цена по запросу', 'code' => '12274772', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products/753091-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт'],
            ['id' => 153415, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-200-PPVA-N3', 'price' => '8 629 ₽', 'code' => '1366955', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100123964-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 333, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-10-I-P-A', 'price' => '3 103 ₽', 'code' => '536279', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100124268-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
            ['id' => 192555, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-80-P-A', 'price' => '2 737 ₽', 'code' => '19211', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100157374-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 18 недель'],
            ['id' => 153423, 'title' => 'Стандартный пневмоцилиндр Festo DSBC-50-400-PPVA-N3', 'price' => '9 630 ₽', 'code' => '1366958', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100123971-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
            ['id' => 192467, 'title' => 'Круглый пневмоцилиндр Festo DSNU-16-10-P-A', 'price' => '2 433 ₽', 'code' => '19198', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100157034-210x210.webp', 'stock' => 2, 'delivery' => 'На складе 2 шт'],
            ['id' => 347, 'title' => 'Компактный пневмоцилиндр Festo ADN-32-25-A-P-A', 'price' => '3 367 ₽', 'code' => '536272', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100124273-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 16 недель'],
            ['id' => 192541, 'title' => 'Круглый пневмоцилиндр Festo DSNU-20-40-P-A', 'price' => '2 686 ₽', 'code' => '19209', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100157334-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки 15 недель'],
            ['id' => 192331, 'title' => 'Круглый пневмоцилиндр Festo ESNU-40-25-P-A', 'price' => '5 222 ₽', 'code' => '196380', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/festo-products2/D15000100119441-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт']
        ]
    ])@endcomponent

    <!-- Первая секция карточек категорий -->
    @component('partials.showcase.categories-cards', [
        'sectionId' => 'main-categories-section',
        'ariaLabel' => 'Основные категории товаров',
        'mainCategories' => [
            [
                'link' => '/datchiki',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/2073-category-170x170.webp',
                'title' => 'Датчик',
                'categoryType' => 'sensors'
            ],
            [
                'link' => '/pnevmaticheskie-raspredeliteli',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/1549-category-170x170.webp',
                'title' => 'Пневматические распределители',
                'categoryType' => 'distributors'
            ],
            [
                'link' => '/podgotovka-vozduha',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/2259-category-170x170.webp',
                'title' => 'Подготовка воздуха',
                'categoryType' => 'air'
            ],
            [
                'link' => '/pnevmotrubki-i-pnevmoshlangi',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/2499-category-170x170.webp',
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
        'categoryImage' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/4512-category-280x280.webp',
        'categoryLink' => '/pnevmaticheskie-fitingi-i-shtutsery',
        'productsSecond' => [
            ['id' => 344523, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/8-8', 'price' => '141 ₽', 'code' => '200156', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/xcpc-products/XPC-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 364379, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-8', 'price' => '140 ₽', 'code' => '210155', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36540-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 364376, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-6', 'price' => '124 ₽', 'code' => '210144', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36539-210x210.webp', 'stock' => 551, 'delivery' => 'На складе 551 шт'],
            ['id' => 344490, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/4-8', 'price' => '138 ₽', 'code' => '200266', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => null, 'delivery' => 'Срок поставки уточняйте у менеджера'],
            ['id' => 344448, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/8-6', 'price' => '98 ₽', 'code' => '200255', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 344405, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/4-8', 'price' => '159 ₽', 'code' => '200166', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36629E-210x210.webp', 'stock' => 4, 'delivery' => 'На складе 4 шт'],
            ['id' => 344502, 'title' => 'Штуцер цанговый Naval Pneumatics QS-G1/2-12', 'price' => '250 ₽', 'code' => '200288', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/xcpc-products/XPC-G-210x210.webp', 'stock' => 1, 'delivery' => 'На складе 1 шт'],
            ['id' => 38656, 'title' => 'Тройник цанговый прямой Naval Pneumatics QST-12', 'price' => '25 109 ₽', 'code' => '782211077', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc_36567-210x210.webp', 'stock' => 3, 'delivery' => 'На складе 3 шт'],
            ['id' => 364364, 'title' => 'Муфта цанговая прямая Naval Pneumatics QS-10', 'price' => '182 ₽', 'code' => '210166', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36541-210x210.webp', 'stock' => 265, 'delivery' => 'На складе 265 шт'],
            ['id' => 344365, 'title' => 'Штуцер цанговый Naval Pneumatics QS-1/8-6', 'price' => '120 ₽', 'code' => '200155', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36623E-210x210.webp', 'stock' => 441, 'delivery' => 'На складе 441 шт'],
            ['id' => 344589, 'title' => 'Штуцер цанговый Naval Pneumatics CRQS-G1/4-8', 'price' => '1 177 ₽', 'code' => '221115', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/xcpc-products/xcpc-xmpcs-210x210.webp', 'stock' => 52, 'delivery' => 'На складе 52 шт'],
            ['id' => 364316, 'title' => 'Муфта цанговая переходная Naval Pneumatics QS-8-6', 'price' => '140 ₽', 'code' => '210154', 'img' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/naval-compressors-products/nc36547-210x210.webp', 'stock' => 880, 'delivery' => 'На складе 880 шт']
        ]
    ])@endcomponent

    <!-- Вторая секция карточек категорий -->
    @component('partials.showcase.categories-cards', [
        'sectionId' => 'secondary-categories-section',
        'ariaLabel' => 'Дополнительные категории товаров',
        'mainCategories' => [
            [
                'link' => '/ustroystva-kontrolya',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/5226-category-170x170.webp',
                'title' => 'Устройства контроля',
                'categoryType' => 'control'
            ],
            [
                'link' => '/elektrotehnicheskoe-oborudovanie',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/brand-category/new/5222-category-170x170.webp',
                'title' => 'Электротехническое оборудование',
                'categoryType' => 'electric'
            ],
            [
                'link' => '/bloki-pitaniya',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/5215-category-170x170.webp',
                'title' => 'Блоки питания',
                'categoryType' => 'block'
            ],
            [
                'link' => '/provoda-i-kabeli',
                'image' => 'https://447a5d98-70e0-46f8-8f2a-f46df7dacaa6.selcdn.net/images/cache/catalog/categories-png/2754-category-170x170.webp',
                'title' => 'Провода и кабели',
                'categoryType' => 'cabel'
            ]
        ]
    ])@endcomponent

    @include('components.sections.request-section')
    
    @include('components.sections.advantages-section')
@endsection
