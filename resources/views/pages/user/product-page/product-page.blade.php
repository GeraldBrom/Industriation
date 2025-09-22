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

  /* Стили для предотвращения мерцания кнопок */
  .btn-compare-card, .btn-wishlist-card {
    border: none;
    background: transparent;
    cursor: pointer;
    display: flex;
    align-items: center;
    transition: transform 0.2s ease;
    position: relative;
    padding: 0;
  }

  .btn-compare-card.with-text, .btn-wishlist-card.with-text {
    width: auto !important;
    height: auto !important;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0;
    background: none;
    border: none;
  }

  .btn-compare-card .icon-container, .btn-wishlist-card .icon-container {
    position: relative;
    width: 30px;
    height: 30px;
    flex-shrink: 0;
  }

  .btn-compare-card .icon, .btn-wishlist-card .icon {
    position: absolute;
    top: 0;
    left: 0;
    width: 30px;
    height: 30px;
    transition: opacity 0.3s ease, transform 0.3s ease;
    opacity: 0;
    transform: scale(0.8);
  }

  .btn-compare-card .icon.visible, .btn-wishlist-card .icon.visible {
    opacity: 1;
    transform: scale(1);
  }

  .btn-compare-card .product-actions__text, .btn-wishlist-card .product-actions__text {
    font-size: 14px;
    color: inherit;
    margin: 0;
  }

  /* Скрываем статичные кнопки когда Vue загрузится */
  [data-vue-component].vue-initialized .btn-compare-card,
  [data-vue-component].vue-initialized .btn-wishlist-card {
    display: none;
  }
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
    
    <!-- Хлебные крошки и действия с товаром -->
    <div class="product__navigation">
        @include('components.navigation.breadcrumbs', ['items' => $breadcrumbs])
        
        {{-- Действия с товаром --}}
        <div class="product-actions">
          <div class="product-actions__buttons">
            {{-- Кнопка сравнения --}}
            <div data-vue-component="BtnCompareCard"
                 data-product-id="{{ $product['id'] ?? '' }}"
                 data-aria-label="Добавить в сравнение {{ $product['name'] ?? '' }}"
                 data-show-text="true"
                 data-text="В сравнение"
                 data-initial-active="{{ ($product['is_in_compare'] ?? false) ? 'true' : 'false' }}"
                 class="product-actions__button">
                {{-- Статичная HTML разметка для предотвращения мерцания --}}
                <button class="btn-compare-card {{ ($product['is_in_compare'] ?? false) ? 'active' : '' }} with-text product-actions__button"
                        type="button"
                        aria-label="Добавить в сравнение {{ $product['name'] ?? '' }}">
                    <div class="icon-container product-actions__vue-btn">
                        <img class="icon empty {{ ($product['is_in_compare'] ?? false) ? '' : 'visible' }}"
                             src="/assets/icons/compare/compare-empty.svg"
                             alt="compare">
                        <img class="icon fill {{ ($product['is_in_compare'] ?? false) ? 'visible' : '' }}"
                             src="/assets/icons/compare/compare-fill.svg"
                             alt="compare active">
                    </div>
                    <span class="product-actions__text">В сравнение</span>
                </button>
            </div>

            {{-- Кнопка избранного --}}
            <div data-vue-component="BtnWishlistCard"
                 data-product-id="{{ $product['id'] ?? '' }}"
                 data-aria-label="Добавить в избранное {{ $product['name'] ?? '' }}"
                 data-show-text="true"
                 data-text="В избранное"
                 data-initial-active="{{ ($product['is_in_wishlist'] ?? false) ? 'true' : 'false' }}"
                 class="product-actions__button">
                {{-- Статичная HTML разметка для предотвращения мерцания --}}
                <button class="btn-wishlist-card {{ ($product['is_in_wishlist'] ?? false) ? 'active' : '' }} with-text product-actions__button"
                        type="button"
                        aria-label="Добавить в избранное {{ $product['name'] ?? '' }}">
                    <div class="icon-container product-actions__vue-btn">
                        <img class="icon empty {{ ($product['is_in_wishlist'] ?? false) ? '' : 'visible' }}"
                             src="/assets/icons/wishlist/wishlist-heart-empty.svg"
                             alt="wishlist">
                        <img class="icon fill {{ ($product['is_in_wishlist'] ?? false) ? 'visible' : '' }}"
                             src="/assets/icons/wishlist/wishlist-heart-fill.svg"
                             alt="wishlist active">
                    </div>
                    <span class="product-actions__text">В избранное</span>
                </button>
            </div>
          </div>
          
          {{-- Артикул с кнопкой копирования --}}
          @if($product['sku'] ?? '')
          <div class="product-actions__sku">
            <span class="product-actions__sku-text">Артикул: {{ $product['sku'] }}</span>
            <button class="product-actions__copy-btn" 
                    type="button"
                    data-sku="{{ $product['sku'] ?? '' }}"
                    onclick="navigator.clipboard.writeText(this.dataset.sku); this.classList.add('copied'); setTimeout(() => this.classList.remove('copied'), 1000)"
                    title="Копировать артикул">
              <img src="/assets/icons/ui/copyArticle.svg" 
                   alt="Копировать" 
                   width="16" 
                   height="16">
            </button>
          </div>
          @endif
        </div>
    </div>
    
    <div>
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
                    @php
                        $displayName = '';
                        if (!empty($product['name_split']) && is_array($product['name_split'])) {
                            // Берем только первые 3 части из name_split
                            $firstThreeParts = array_slice($product['name_split'], 0, 3);
                            $displayName = implode(' ', array_filter($firstThreeParts));
                        }
                        if (empty($displayName)) {
                            $displayName = $product['name'] ?? '';
                        }
                    @endphp
                    <h1 class="product__title">{{ $displayName }}</h1>

                    {{-- Заголовок секции "О товаре" --}}
                    <div class="product-specs__header">
                        <h2 class="product-specs__title">О товаре</h2>
                        <button class="product-specs__more" type="button" onclick="switchProductTab('characteristics');" data-tab="#characteristics">
                            <span class="product-specs__more-text">Полные характеристики</span>
                            <div class="product-specs__more-icon">
                                <svg width="6.623047" height="10.114990" viewBox="0 0 6.62305 10.115" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0.5 0.55L5.5 5.05L0.5 9.55" stroke="#262626" stroke-width="1.5"/>
                                </svg>
                            </div>
                        </button>
                    </div>
                    
                    @if(isset($product['attributeGroups']) && is_array($product['attributeGroups']) && count($product['attributeGroups']) > 0)
                        @php
                            $mainAttributes = collect($product['attributeGroups'])
                                ->where('name', '=', 'Шапка')
                                ->flatMap(function($group) {
                                    return $group['attributes'] ?? [];
                                })
                                ->unique('name') // Убираем дублирующиеся атрибуты по имени
                                ->take(6)
                                ->chunk(2); // Группируем по 2 для отображения в строках
                        @endphp
                        
                        @if($mainAttributes->isNotEmpty())
                            <div class="product-specs__list">
                                @foreach($mainAttributes as $attributePair)
                                    <div class="product-specs__item">
                                        @foreach($attributePair as $attribute)
                                            <div class="product-specs__row">
                                                <dt class="product-specs__term">{{ $attribute['name'] ?? '' }}</dt>
                                                <dd class="product-specs__definition
                                                    @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['производитель', 'серия товара']))
                                                        product-specs__definition--link
                                                    @endif
                                                    @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['родина бренда', 'страна производитель', 'страна', 'производство']))
                                                        country-attribute
                                                    @endif
                                                    @if(strlen(implode(', ', $attribute['values'] ?? [])) > 30)
                                                        product-specs__definition--multiline
                                                    @endif"
                                                    @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['родина бренда', 'страна производитель', 'страна', 'производство']))
                                                        data-country-name="{{ implode(', ', $attribute['values'] ?? []) }}"
                                                    @endif>
                                                    {{ implode(', ', $attribute['values'] ?? []) }}
                                                </dd>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    <h3 class="product__actions-title visually-hidden">Действия с товаром</h3>
                    <div class="product__actions"
                         data-product-name="{{ $product['name'] ?? '' }}"
                         data-product-sku="{{ $product['sku'] ?? '' }}"
                         data-product-price="{{ $product['price'] ?? 0 }}"
                         data-product-image="{{ (isset($product['images'][0]['url']) ? \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product['images'][0]['url']) : '') }}"
                         data-product-stock="{{ $product['quantity'] ?? 0 }}"
                         data-product-unit="{{ $product['quantity_metric'] ?? '' }}">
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
                        <div class="purchase__card">
                            <div class="purchase__content">
                                {{-- Статус доставки --}}
                                <div class="purchase__status">
                                    <div class="purchase__status-info">
                                        <img src="/assets/icons/ui/CheckboxSet.svg" alt="Стандарт">
                                        <div class="purchase__status-details">
                                            <h3 class="purchase__status-title">Стандарт</h3>
                                            <div class="purchase__status-tags">
                                                @if(empty($product['price']) || $product['price'] <= 0)
                                                    <span class="purchase__status-tag">Срок уточняйте у менеджера</span>
                                                @elseif(($product['quantity'] ?? 0) > 0)
                                                    <span class="purchase__status-tag">На складе {{ $product['quantity'] ?? 0 }} {{ $product['quantity_metric'] ?? 'шт.' }}</span>
                                                @else
                                                    <span class="purchase__status-tag">Нет в наличии</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="purchase__status-badge">
                                        @if(!empty($product['price']) && $product['price'] > 0)
                                            <span>{{ number_format($product['price'], 0, '.', ' ') }}</span>
                                            <span>₽</span>
                                        @elseif(($product['quantity'] ?? 0) > 0)
                                            Под заказ
                                        @else
                                            Под заказ
                                        @endif
                                    </div>
                                </div>

                                {{-- Действия --}}
                                <div class="purchase__actions">
                                    {{-- Vue компонент кнопки добавления в корзину --}}
                                    <div data-vue-component="BtnCheckoutPage" 
                                         data-product-id="{{ $product['id'] ?? '' }}"
                                         data-price="{{ (empty($product['price']) || $product['price'] <= 0) ? 'null' : $product['price'] }}"
                                         data-in-stock="{{ ($product['quantity'] ?? 0) > 0 ? 'true' : 'false' }}"
                                         data-has-analogue="false"
                                         data-aria-label="Добавить в корзину">
                                    </div>

                                    {{-- Информация об оплате --}}
                                    <div class="purchase__payment-info">
                                        <a href="/delivery" class="purchase__payment-link">
                                            <span class="purchase__payment-text">Полные условия оплаты</span>
                                            <div class="purchase__payment-icon">
                                                <svg width="6.623047" height="10.114990" viewBox="0 0 6.62305 10.115" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M0.5 0.55L5.5 5.05L0.5 9.55" stroke="#525252" stroke-width="1.5"/>
                                                </svg>
                                            </div>
                                        </a>
                                        <p class="purchase__tax-info">Цена включает НДС</p>
                                    </div>
                                </div>
                            </div>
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