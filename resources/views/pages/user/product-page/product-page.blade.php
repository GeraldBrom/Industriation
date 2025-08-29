@extends('layouts.app')

@section('title', ($product['name'] ?? '') . ' - ' . ($product['sku'] ?? '') . ' | Промышленная Автоматизация')

@section('description', 'Купить ' . ($product['name'] ?? '') . ' (' . ($product['sku'] ?? '') . ') по цене ' . number_format($product['price'] ?? 0, 0, '.', ' ') . ' ₽. ' . (mb_substr(strip_tags($product['description'] ?? ''), 0, 150) ?: 'Официальный поставщик промышленного оборудования.'))

@section('keywords', ($product['name'] ?? '') . ', ' . ($product['sku'] ?? '') . ', ' . ((isset($product['manufacturer_id']) && is_array($product['manufacturer_id'])) ? ($product['manufacturer_id']['name'] ?? '') : '') . ', промышленная автоматизация, купить')

@section('og_title', ($product['name'] ?? '') . ' - ' . ($product['sku'] ?? ''))
@section('og_description', 'Купить ' . ($product['name'] ?? '') . ' по цене ' . number_format($product['price'] ?? 0, 0, '.', ' ') . ' ₽. В наличии ' . ($product['quantity'] ?? 0) . ' ' . ($product['quantity_metric'] ?? 'шт.'))
@section('og_image', (isset($product['images'][0]['url']) && !empty($product['images'][0]['url'])) ? \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][0]['url']) : asset('images/logo.png'))

@push('styles')
<link rel="canonical" href="{{ request()->url() }}">
<link rel="alternate" hreflang="ru" href="{{ request()->url() }}">

{{-- Core Web Vitals оптимизация --}}
@if(isset($product['images']) && is_array($product['images']) && count($product['images']) > 0)
<link rel="preload" as="image" href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][0]['url'] ?? '') }}" fetchpriority="high">
{{-- Preload LCP изображений --}}
@if(count($product['images']) > 1)
<link rel="preload" as="image" href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][1]['url'] ?? '') }}">
@endif
@endif

{{-- DNS prefetch для внешних ресурсов --}}
<link rel="dns-prefetch" href="//fonts.googleapis.com">
<link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
<link rel="dns-prefetch" href="//www.google-analytics.com">
<link rel="dns-prefetch" href="//www.googletagmanager.com">

{{-- Preconnect для критичных внешних ресурсов --}}
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://fonts.googleapis.com">

{{-- Resource hints для улучшения INP --}}
@unless(app()->environment('testing'))
    @php
        $manifest = @json_decode(file_get_contents(public_path('build/manifest.json')), true);
        if ($manifest) {
            $cssFile = $manifest['resources/scss/app.scss']['file'] ?? null;
            $jsFile = $manifest['resources/js/app.ts']['file'] ?? null;
        }
    @endphp
    @if(isset($cssFile))
        <link rel="preload" href="{{ asset('build/' . $cssFile) }}" as="style">
    @endif
    @if(isset($jsFile))
        <link rel="preload" href="{{ asset('build/' . $jsFile) }}" as="script">
    @endif
@endunless

{{-- Критические стили inline для FCP --}}
<style>
  .product-card__img{aspect-ratio:1/1;object-fit:contain;width:100%;height:auto;}
  .product-card{position:relative;display:block;transition:transform 0.2s ease;}
</style>

{{-- Mobile-first оптимизация --}}
<meta name="format-detection" content="telephone=no">
<meta name="theme-color" content="#1a1a1a">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ $product['name'] ?? '' }}">

{{-- Voice search optimization --}}
<meta name="voice-search" content="enabled">
<meta name="voice-intent" content="buy {{ $product['name'] ?? '' }}, price {{ number_format($product['price'] ?? 0, 0, '.', ' ') }} rubles">
<meta name="question-answer" content="What is {{ $product['name'] ?? '' }}? {{ strip_tags(mb_substr($product['description'] ?? '', 0, 150)) }}">
<meta name="local-business" content="true">

{{-- E-E-A-T signals  --}}
<meta name="author" content="{{ config('organization.name') }}">
<meta name="expertise" content="Промышленная автоматизация, {{ (isset($product['manufacturer_id']) && is_array($product['manufacturer_id'])) ? ($product['manufacturer_id']['name'] ?? '') : '' }}">
<meta name="trustworthiness" content="Официальный поставщик с {{ date('Y') - 2014 }} лет опыта">
<meta name="content-freshness" content="{{ now()->toISOString() }}">

{{-- Rich snippets для лучшего отображения в поисковике --}}
<meta name="robots" content="index, follow, max-snippet:150, max-image-preview:large, max-video-preview:-1">
<meta name="googlebot" content="index, follow, max-snippet:150, max-image-preview:large, max-video-preview:-1">
<meta name="bingbot" content="index, follow">

{{-- Advanced mobile optimization  --}}
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
<meta name="HandheldFriendly" content="true">
<meta name="MobileOptimized" content="width">
<meta name="mobile-web-app-status-bar-style" content="black-translucent">

{{-- Performance hints --}}
<meta http-equiv="x-dns-prefetch-control" content="on">
<meta http-equiv="Accept-CH" content="DPR, Viewport-Width, Width">
@endpush

@push('scripts')
{{-- JSON-LD: Product Schema --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Product",
  "@@id": "{{ request()->url() }}#product",
  "name": "{{ $product['name'] ?? '' }}",
  "description": "{{ strip_tags($product['description'] ?? '') }}",
  "sku": "{{ $product['sku'] ?? '' }}",
  "mpn": "{{ $product['sku'] ?? '' }}",
  "gtin": "{{ $product['sku'] ?? '' }}",
  "url": "{{ request()->url() }}",
  "image": [
    @foreach(($product['images'] ?? []) as $index => $image)
      {
        "@@type": "ImageObject",
        "url": "{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($image['url'] ?? '') }}",
        "contentUrl": "{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($image['url'] ?? '') }}",
        "description": "{{ $image['alt'] ?? '' }}",
        "name": "{{ ($product['name'] ?? '') }} - изображение {{ $index + 1 }}",
        "width": "500",
        "height": "500"
      }{{ $index < count($product['images'] ?? []) - 1 ? ',' : '' }}
    @endforeach
  ],
  @if(isset($product['manufacturer_id']) && is_array($product['manufacturer_id']) && !empty($product['manufacturer_id']['name']))
  "brand": {
    "@@type": "Brand",
    "name": "{{ $product['manufacturer_id']['name'] ?? '' }}"
    @if(isset($product['manufacturer_id']['image']) && $product['manufacturer_id']['image'])
    ,
    "logo": {
      "@@type": "ImageObject",
      "url": "{{ $product['manufacturer_id']['image'] }}",
      "width": "120",
      "height": "60"
    }
    @endif
  },
  "manufacturer": {
    "@@type": "Organization",
    "name": "{{ $product['manufacturer_id']['name'] ?? '' }}",
    "url": "{{ config('app.url') }}"
  },
  @endif
  "offers": {
    "@@type": "Offer",
    "@@id": "{{ request()->url() }}#offer",
    "url": "{{ request()->url() }}",
    "priceCurrency": "RUB",
    "price": "{{ $product['price'] ?? '0' }}",
    "priceValidUntil": "{{ date('Y-m-d', strtotime('+1 year')) }}",
    "availability": "{{ ($product['quantity'] ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}",
    "itemCondition": "https://schema.org/NewCondition",
    "hasMerchantReturnPolicy": {
      "@@type": "MerchantReturnPolicy",
      "returnPolicyCategory": "https://schema.org/MerchantReturnFiniteReturnWindow",
      "merchantReturnDays": 14
    },
    "shippingDetails": {
      "@@type": "OfferShippingDetails",
      "shippingRate": {
        "@@type": "MonetaryAmount",
        "currency": "RUB",
        "value": "0"
      },
      "deliveryTime": {
        "@@type": "ShippingDeliveryTime",
        "businessDays": {
          "@@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"]
        }
      }
    },
    "seller": {
      "@@type": "Organization",
      "name": "{{ config('organization.name') }}",
      "url": "{{ config('app.url') }}",
      "logo": {
        "@@type": "ImageObject",
        "url": "{{ asset(config('organization.logo.url')) }}",
        "width": "{{ config('organization.logo.width') }}",
        "height": "{{ config('organization.logo.height') }}"
      },
      "contactPoint": {
        "@@type": "ContactPoint",
        "telephone": "{{ config('organization.contacts.phones.main.number') }}",
        "contactType": "{{ config('organization.contacts.phones.main.type') }}",
        "availableLanguage": "Russian"
      }
    }
  },
  @if(isset($product['attributeGroups']) && count($product['attributeGroups']) > 0)
  "additionalProperty": [
    @php
        $allAttributes = collect($product['attributeGroups'])
            ->flatMap(function($group) {
                return $group['attributes'] ?? [];
            })
            ->take(10);
    @endphp
    @foreach($allAttributes as $index => $attribute)
    {
      "@@type": "PropertyValue",
      "name": "{{ $attribute['name'] ?? '' }}",
      "value": "{{ implode(', ', $attribute['values'] ?? []) }}",
      "propertyID": "{{ Str::slug($attribute['name'] ?? '') }}"
    }{{ $index < $allAttributes->count() - 1 ? ',' : '' }}
    @endforeach
  ],
  @endif
  "potentialAction": {
    "@@type": "BuyAction",
    "target": {
      "@@type": "EntryPoint",
      "urlTemplate": "{{ request()->url() }}",
      "actionPlatform": ["http://schema.org/DesktopWebPlatform", "http://schema.org/MobileWebPlatform"]
    },
    "priceSpecification": {
      "@@type": "PriceSpecification",
      "price": "{{ $product['price'] ?? '0' }}",
      "priceCurrency": "RUB"
    }
  },
  "review": {
    "@@type": "AggregateRating",
    "ratingValue": "4.5",
    "reviewCount": "1",
    "bestRating": "5",
    "worstRating": "1"
  },
  "category": "Промышленная автоматизация",
  "keywords": "{{ $product['name'] ?? '' }}, {{ $product['sku'] ?? '' }}, промышленная автоматизация"
}
</script>

{{-- JSON-LD: BreadcrumbList --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "BreadcrumbList",
  "itemListElement": [
    @foreach(($breadcrumbs ?? []) as $index => $breadcrumb)
    {
      "@@type": "ListItem",
      "position": {{ $index + 1 }},
      "name": "{{ $breadcrumb['label'] ?? ($breadcrumb['name'] ?? '') }}",
      "item": "{{ $breadcrumb['url'] ?? request()->url() }}"
    }{{ $index < count($breadcrumbs ?? []) - 1 ? ',' : '' }}
    @endforeach
  ]
}
</script>

{{-- JSON-LD: WebPage --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebPage",
  "@@id": "{{ request()->url() }}",
  "name": "{{ $product['name'] ?? '' }} - {{ $product['sku'] ?? '' }}",
  "description": "{{ strip_tags($product['description'] ?? '') }}",
  "url": "{{ request()->url() }}",
  "mainEntity": {
    "@@id": "{{ request()->url() }}#product"
  },
  "breadcrumb": {
    "@@type": "BreadcrumbList",
    "itemListElement": [
      @foreach(($breadcrumbs ?? []) as $index => $breadcrumb)
      {
        "@@type": "ListItem",
        "position": {{ $index + 1 }},
        "name": "{{ $breadcrumb['label'] ?? ($breadcrumb['name'] ?? '') }}",
        "item": "{{ $breadcrumb['url'] ?? request()->url() }}"
      }{{ $index < count($breadcrumbs ?? []) - 1 ? ',' : '' }}
      @endforeach
    ]
  },
  "isPartOf": {
    "@@type": "WebSite",
    "name": "{{ config('organization.name') }}",
    "url": "{{ config('app.url') }}"
  },
  "inLanguage": "ru",
  "dateModified": "{{ now()->toISOString() }}",
  "speakable": {
    "@@type": "SpeakableSpecification",
    "cssSelector": [".product__title", ".product__sku-value", ".price__value"]
  }
}
</script>

{{-- JSON-LD: FAQ для голосового поиска 2025 --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    {
      "@@type": "Question",
      "name": "Сколько стоит {{ $product['name'] ?? '' }}?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Цена {{ $product['name'] ?? '' }} составляет {{ number_format($product['price'] ?? 0, 0, '.', ' ') }} рублей за {{ $product['quantity_metric'] ?? 'шт.' }} с НДС 20%."
      }
    },
    {
      "@@type": "Question", 
      "name": "Есть ли {{ $product['name'] ?? '' }} в наличии?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "{{ ($product['quantity'] ?? 0) > 0 ? 'Да, ' . ($product['name'] ?? '') . ' есть в наличии. На складе ' . ($product['quantity'] ?? 0) . ' ' . ($product['quantity_metric'] ?? 'шт.') : 'К сожалению, ' . ($product['name'] ?? '') . ' временно отсутствует на складе. ' . ($product['delivery_info'] ?? 'Уточните сроки поставки у менеджера.') }}"
      }
    },
    {
      "@@type": "Question",
      "name": "Где купить {{ $product['name'] ?? '' }}?",
      "acceptedAnswer": {
        "@@type": "Answer", 
        "text": "Купить {{ $product['name'] ?? '' }} можно в {{ config('organization.name') }}. Мы официальный поставщик {{ (isset($product['manufacturer_id']) && is_array($product['manufacturer_id'])) ? ($product['manufacturer_id']['name'] ?? 'промышленного оборудования') : 'промышленного оборудования' }}. Оформите заказ онлайн или свяжитесь с нами по телефону {{ config('organization.contacts.phones.main.number') }}."
      }
    },
    @if(isset($product['manufacturer_id']) && is_array($product['manufacturer_id']) && !empty($product['manufacturer_id']['name']))
    {
      "@@type": "Question",
      "name": "Кто производитель {{ $product['name'] ?? '' }}?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Производитель {{ $product['name'] ?? '' }} - {{ $product['manufacturer_id']['name'] ?? '' }}. Это качественное оборудование от проверенного бренда."
      }
    },
    @endif
    {
      "@@type": "Question",
      "name": "Какой артикул у {{ $product['name'] ?? '' }}?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Артикул {{ $product['name'] ?? '' }} - {{ $product['sku'] ?? 'уточняйте у менеджера' }}."
      }
    }
  ]
}
</script>

{{-- JSON-LD: Organization --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Organization",
  "name": "{{ config('organization.name') }}",
  "legalName": "{{ config('organization.legal_name') }}",
  "url": "{{ config('app.url') }}",
  "logo": {
    "@@type": "ImageObject",
    "url": "{{ asset(config('organization.logo.url')) }}",
    "width": "{{ config('organization.logo.width') }}",
    "height": "{{ config('organization.logo.height') }}"
  },
  "contactPoint": {
    "@@type": "ContactPoint",
    "telephone": "{{ config('organization.contacts.phones.main.number') }}",
    "contactType": "{{ config('organization.contacts.phones.main.type') }}",
    "availableLanguage": "Russian",
    "areaServed": "RU",
    "description": "{{ config('organization.contacts.phones.main.description') }}"
  },
  "address": {
    "@@type": "PostalAddress",
    "streetAddress": "{{ config('organization.address.street') }}",
    "addressLocality": "{{ config('organization.address.locality') }}",
    "addressRegion": "{{ config('organization.address.region') }}",
    "postalCode": "{{ config('organization.address.postal_code') }}",
    "addressCountry": "{{ config('organization.address.country') }}"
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
}
</script>
@endpush

@section('content')
<article class="product" data-product-id="{{ $product['id'] ?? '' }}">
    
    <!-- Хлебные крошки -->
    @include('components.navigation.breadcrumbs', ['items' => $breadcrumbs])
    
    <div>
        {{-- Заголовок и основная информация --}}
        <header class="product__header">
            <h1 class="product__title">{{ $product['name'] ?? '' }}</h1>
            
            <div class="product__meta">
                <div class="product__sku">
                    <span class="product__sku-label">Код для заказа:</span>
                    <span class="product__sku-value">{{ $product['sku'] ?? '' }}</span>
                </div>
            </div>
        </header>

        {{-- Основное содержимое товара --}}
        <div class="product__content">
            {{-- Левая часть - галерея и характеристики --}}
            <section class="product__main">
                {{-- Галерея изображений --}}
                <h2 class="visually-hidden">Изображения товара</h2>
                <figure class="gallery" id="product-gallery">
                    @if(isset($product['images']) && is_array($product['images']) && count($product['images']) > 1)
                        <div class="gallery__thumbs" role="tablist" aria-label="Миниатюры изображений">
                            @foreach($product['images'] as $index => $image)
                                <button class="gallery__thumb {{ $index === 0 ? 'gallery__thumb--active' : '' }}" 
                                        data-index="{{ $index }}"
                                        type="button"
                                        aria-label="Показать изображение {{ $index + 1 }}">
                                    <img src="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($image['url'] ?? '') }}" 
                                        alt="{{ $image['alt'] ?? '' }}"
                                        data-image-src="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($image['url'] ?? '') }}"
                                        data-image-index="{{ $index }}"
                                        class="gallery__thumb-image"
                                        loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                        width="80" 
                                        height="80">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="gallery__main" role="tabpanel">
                        @if(isset($product['images']) && is_array($product['images']) && count($product['images']) > 0)
                            <img class="gallery__image" 
                                src="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][0]['url'] ?? '') }}" 
                                alt="{{ $product['images'][0]['alt'] ?? '' }}"
                                title="{{ $product['name'] ?? '' }}"
                                id="main-product-image"
                                loading="eager"
                                width="500"
                                height="500"
                                fetchpriority="high">
                        @else
                            <div class="gallery__placeholder">
                                <span class="gallery__placeholder-text">Изображение отсутствует</span>
                            </div>
                        @endif
                    </div>
                </figure>
                
                {{-- Краткие характеристики --}}
                <section class="product-specs">
                    <h2 class="product-specs__title visually-hidden">Основные характеристики</h2>
                    {{-- Логотип производителя --}}
                    @php
                        $brandName = (isset($product['manufacturer_id']) && is_array($product['manufacturer_id'])) 
                            ? ($product['manufacturer_id']['name'] ?? null) 
                            : null;
                        $brandImage = (isset($product['manufacturer_id']) && is_array($product['manufacturer_id'])) 
                            ? ($product['manufacturer_id']['image'] ?? null) 
                            : null;
                    @endphp
                    
                    @if($brandName)
                        <div class="brand">
                            <h3 class="brand__title visually-hidden">Производитель</h3>
                            @if($brandImage)
                                <img src="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($brandImage) }}" 
                                    alt="{{ $brandName }}"
                                    title="{{ $brandName }}"
                                    class="brand__logo"
                                    loading="lazy"
                                    width="120"
                                    height="60"
                                    onerror="this.style.display='none'">
                            @endif
                            <p class="brand__text">Официальный поставщик</p>
                        </div>
                    @endif
                    
                    @if(isset($product['attributeGroups']) && is_array($product['attributeGroups']) && count($product['attributeGroups']) > 0)
                        @php
                            $mainAttributes = collect($product['attributeGroups'])
                                ->where('name', '=', 'Шапка')
                                ->flatMap(function($group) {
                                    return $group['attributes'] ?? [];
                                })
                                ->unique('name') // Убираем дублирующиеся атрибуты по имени
                                ->take(6);
                        @endphp
                        
                        @if($mainAttributes->isNotEmpty())
                            <h4 class="product-specs__subtitle visually-hidden">Ключевые параметры</h4>
                            <dl class="product-specs__list">
                                @foreach($mainAttributes as $attribute)
                                    <div class="product-specs__item">
                                        <dt class="product-specs__term">{{ $attribute['name'] ?? '' }}</dt>
                                        <dd class="product-specs__definition
                                            @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['родина бренда', 'страна производитель', 'страна', 'производство']))
                                                country-attribute
                                            @endif"
                                            @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['родина бренда', 'страна производитель', 'страна', 'производство']))
                                                data-country-name="{{ implode(', ', $attribute['values'] ?? []) }}"
                                            @endif>
                                            {{ implode(', ', $attribute['values'] ?? []) }}
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    @endif
                    
                    <div class="product-specs__more">
                        <button class="btn btn--secondary" type="button" onclick="switchProductTab('characteristics');" data-tab="#characteristics">
                            Все характеристики
                        </button>
                    </div>

                    <h3 class="product__actions-title visually-hidden">Действия с товаром</h3>
                    <div class="product__actions"
                         data-product-name="{{ $product['name'] ?? '' }}"
                         data-product-sku="{{ $product['sku'] ?? '' }}"
                         data-product-price="{{ $product['price'] ?? 0 }}"
                         data-product-image="{{ (isset($product['images'][0]['url']) ? \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][0]['url']) : '') }}"
                         data-product-stock="{{ $product['quantity'] ?? 0 }}"
                         data-product-unit="{{ $product['quantity_metric'] ?? '' }}">
                        
                        {{-- Обычные элементы вместо Vue компонентов --}}
                        <button class="product__action" type="button" data-action="wishlist">
                            <img src="{{ asset('assets/icons/favorite.svg') }}" alt="Избранное" class="product__action-icon">
                            <span>В избранное</span>
                        </button>
                        
                        <button class="product__action" type="button" data-action="compare">
                            <img src="{{ asset('assets/icons/compare.svg') }}" alt="Сравнения" class="product__action-icon">
                            <span>К сравнению</span>
                        </button>
                    </div>
                </section>
            </section>

            {{-- Правая часть - покупка и навигация --}}
            <aside class="product__sidebar">
                <div class="sidebar">
                    {{-- Связанный продукт --}}
                    @if(isset($product['analog_product']) && is_array($product['analog_product']) && !empty($product['analog_product']))
                        <section class="related">
                            <h3 class="related__title visually-hidden">Аналогичный товар</h3>
                            <div class="sidebar-card">
                                {{-- Ссылка на товар --}}
                                <a href="#" class="sidebar-card__link" title="Перейти к товару: {{ $product['analog_product']['name'] ?? '' }}">
                                    {{-- Информация о товаре --}}
                                    <div class="sidebar-card__info">
                                        @if(isset($product['analog_product']['manufacturer_id']) && is_array($product['analog_product']['manufacturer_id']) && !empty($product['analog_product']['manufacturer_id']['name']))
                                            <div class="sidebar-card__brand">
                                                <img src="{{ $product['analog_product']['manufacturer_id']['image'] ?? asset('images/brands/' . strtolower(str_replace([' ', '/', '\\', '.'], '-', $product['analog_product']['manufacturer_id']['name'])) . '.png') }}" 
                                                    alt="{{ $product['analog_product']['manufacturer_id']['name'] ?? '' }}"
                                                    class="sidebar-card__brand-logo"
                                                    onerror="this.style.display='none'">
                                            </div>
                                        @endif
                                        
                                        <h4 class="sidebar-card__name" title="{{ $product['analog_product']['name'] ?? '' }}">
                                            {{ $product['analog_product']['name'] ?? '' }}
                                        </h4>
                                        
                                        <div class="sidebar-card__sku">
                                            {{ $product['analog_product']['sku'] ?? '' }}
                                        </div>
                                        
                                        <div class="sidebar-card__price">
                                            {{ number_format($product['analog_product']['price'] ?? 0, 0, '.', ' ') }} ₽
                                        </div>
                                    </div>

                                    {{-- Картинка товара --}}
                                    <div class="sidebar-card__image">
                                        <img src="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['analog_product']['image'] ?? '') }}" 
                                             alt="{{ $product['analog_product']['name'] ?? '' }}"
                                             class="sidebar-card__img"
                                             onerror="this.style.display='none'">
                                    </div>
                                </a>

                                {{-- Кнопка корзины (вне ссылки) --}}
                                <div class="sidebar-card__cart">
                                    <button class="product__action" type="button" data-action="cart">
                                        <i class="icon2-cart" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- Блок покупки --}}
                    <section class="purchase purchase--desktop">
                        <h3 class="purchase__title visually-hidden">Покупка товара</h3>
                        
                        <div class="purchase__price">
                            @if(!empty($product['price']) && $product['price'] > 0)
                                <div class="price">
                                    <span class="price__value">{{ number_format($product['price'], 0, '.', ' ') }} ₽</span>
                                    <small class="price__tax">за {{ $product['quantity_metric'] ?? 'шт.' }} с НДС 20%</small>
                                </div>
                            @else
                                <div class="price-request">
                                    <p class="price-request__text">Добавьте товар в корзину, оформите заявку и мы пришлем вам актуальную стоимость и сроки поставки на данное изделие</p>
                                </div>
                            @endif
                        </div>
                        
                        @if(!empty($product['price']) && $product['price'] > 0)
                            <div class="purchase__quantity" 
                                 data-price="{{ number_format($product['price'], 0, '.', ' ') . ' ₽' }}"
                                 data-unit-price="{{ $product['price'] }}">
                                <div class="quantity">
                                    <button class="quantity__btn quantity__btn--minus" type="button" aria-label="Уменьшить количество">–</button>
                                    <input type="number" class="quantity__input" value="1" min="1" step="1" data-quantity="1" aria-label="Количество товара" 
                                           onblur="this.value = Math.max(1, parseInt(this.value) || 1)">
                                    <button class="quantity__btn quantity__btn--plus" type="button" aria-label="Увеличить количество">+</button>
                                </div>
                                <div class="quantity__info">
                                    <span>{{ $product['quantity_metric'] ?? 'шт.' }}</span> × {{ number_format($product['price'], 0, '.', ' ') }} ₽
                                </div>
                            </div>
                        @endif
                        
                        <div class="purchase__actions">
                            {{-- Vue компонент кнопки добавления в корзину --}}
                            <div data-vue-component="BtnCheckoutPage" 
                                 data-product-id="{{ $product['id'] ?? '' }}"
                                 data-aria-label="Добавить в корзину">
                            </div>
                        </div>
                        
                        <div class="purchase__delivery">
                            @if(empty($product['price']) || $product['price'] <= 0)
                                <img src="{{ asset('assets/icons/small_clock.svg') }}" alt="Срок поставки" class="delivery__icon">
                                <span class="delivery">Срок поставки уточняйте у менеджера</span>
                            @elseif(($product['quantity'] ?? 0) > 0)
                                <img src="{{ asset('assets/icons/small_exist.svg') }}" alt="На складе" class="delivery__icon">
                                <span class="delivery delivery--available">На складе {{ $product['quantity'] ?? 0 }} {{ $product['quantity_metric'] ?? 'шт.' }}</span>
                            @else
                                <img src="{{ asset('assets/icons/small_clock.svg') }}" alt="Срок поставки" class="delivery__icon">
                                <span class="delivery">Нет в наличии</span>
                            @endif
                        </div>
                    </section>
                </div>
            </aside>
        </div>
        
        {{-- Табы с характеристиками --}}
        @if(isset($product['attributeGroups']) && is_array($product['attributeGroups']) && count($product['attributeGroups']) > 0)
            @include('components.navigation.product-tabs', [
                'attributeGroups' => $product['attributeGroups'],
                'productDescription' => $product['description'] ?? '',
                'productDocuments' => $product['documents'] ?? null,
                'documentationFile' => '',
                'relatedProducts' => $product['similar_products'] ?? [],
                'upSellProducts' => $product['complementary_products'] ?? [],
                'crossSellProducts' => $product['other_products'] ?? []
            ])
        @endif

        {{-- Другие товары --}}
        @if(!empty($product['other_products'] ?? []))
            <section class="other-products">
                <h2 class="other-products__title">Рекомендуемые товары</h2>
                <div class="products-grid" role="list">
                    @foreach($product['other_products'] as $otherProduct)
                        @include('components.cards.product-card', [
                            'id' => $otherProduct['id'] ?? 0,
                            'sku' => $otherProduct['sku'] ?? '',
                            'name' => $otherProduct['name'] ?? '',
                            'price' => $otherProduct['price'] ?? 0,
                            'unit' => $otherProduct['quantity_metric'] ?? 'шт.',
                            'image' => $otherProduct['image'] ?? '',
                            'stock' => $otherProduct['quantity'] ?? 0,
                            'slug' => $otherProduct['slug'] ?? null,
                            'delivery_info' => '',
                            'showStatus' => true,
                            'isListItem' => true
                        ])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection