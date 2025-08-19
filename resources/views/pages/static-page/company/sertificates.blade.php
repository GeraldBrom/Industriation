@extends('layouts.app')

@section('title', 'Сертификаты качества и соответствия | Промышленная Автоматизация')

@section('meta')
<meta name="description" content="Официальные сертификаты качества от ведущих производителей AIGNEP, Camozi, GOETZE, NBPT, TEKO, XCPC. Подтверждение соответствия международным стандартам.">
<meta name="keywords" content="сертификаты качества, промышленная автоматизация, AIGNEP, Camozi, GOETZE, стандарты ISO, сертификация">
<meta property="og:title" content="Сертификаты качества и соответствия | Промышленная Автоматизация">
<meta property="og:description" content="Официальные сертификаты качества от ведущих производителей. Подтверждение соответствия международным стандартам.">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ route('sertificates') }}">
<link rel="canonical" href="{{ route('sertificates') }}">
@endsection

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Документация', 'url' => '#documents'],
    ['label' => 'Сертификаты', 'url' => null]
];

// Массив сертификатов с расширенной информацией для Schema.org
$certificates = [
    [
        'title' => 'Сертификат AIGNEP 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат AIGNEP 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат AIGNEP 2025.pdf',
        'manufacturer' => 'AIGNEP',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции AIGNEP на 2025 год'
    ],
    [
        'title' => 'Сертификат Camozi 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат Camozi 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат Camozi 2025.pdf',
        'manufacturer' => 'Camozi',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции Camozi на 2025 год'
    ],
    [
        'title' => 'Сертификат GOETZE 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат GOETZE 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат GOETZE 2025.pdf',
        'manufacturer' => 'GOETZE',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции GOETZE на 2025 год'
    ],
    [
        'title' => 'Сертификат NBPT 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат NBPT 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат NBPT 2025.pdf',
        'manufacturer' => 'NBPT',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции NBPT на 2025 год'
    ],
    [
        'title' => 'Сертификат TEKO 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат TEKO 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат TEKO 2025.pdf',
        'manufacturer' => 'TEKO',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции TEKO на 2025 год'
    ],
    [
        'title' => 'Сертификат XCPC 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат XCPC 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат XCPC 2025.pdf',
        'manufacturer' => 'XCPC',
        'dateIssued' => '2025-01-01',
        'description' => 'Официальный сертификат качества продукции XCPC на 2025 год'
    ]
];
@endphp

@section('content')
<!-- Schema.org разметка для страницы сертификатов -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "CollectionPage",
  "name": "Сертификаты качества и соответствия",
  "description": "Официальные сертификаты качества от ведущих производителей промышленной автоматизации",
  "url": "{{ route('sertificates') }}",
  "mainEntity": {
    "@@type": "ItemList",
    "numberOfItems": {{ count($certificates) }},
    "itemListElement": [
      @foreach($certificates as $index => $certificate)
      {
        "@@type": "CreativeWork",
        "position": {{ $index + 1 }},
        "name": "{{ $certificate['title'] }}",
        "description": "{{ $certificate['description'] }}",
        "url": "{{ asset($certificate['pdf']) }}",
        "image": "{{ asset($certificate['image']) }}",
        "author": {
          "@@type": "Organization",
          "name": "{{ $certificate['manufacturer'] }}"
        },
        "publisher": {
          "@@type": "Organization",
          "name": "{{ config('organization.name') }}",
          "url": "{{ config('app.url') }}"
        },
        "datePublished": "{{ $certificate['dateIssued'] }}",
        "encodingFormat": "application/pdf",
        "genre": "Сертификат качества",
        "inLanguage": "ru",
        "isAccessibleForFree": true,
        "license": "https://creativecommons.org/licenses/by/4.0/",
        "about": {
          "@@type": "Thing",
          "name": "Промышленная автоматизация",
          "description": "Оборудование для промышленной автоматизации"
        }
      }@if($index < count($certificates) - 1),@endif
      @endforeach
    ]
  },
  "breadcrumb": {
    "@@type": "BreadcrumbList",
    "itemListElement": [
      {
        "@@type": "ListItem",
        "position": 1,
        "name": "Главная",
        "item": "{{ config('app.url') }}"
      },
      {
        "@@type": "ListItem",
        "position": 2,
        "name": "Документация",
        "item": "{{ config('app.url') }}/#documents"
      },
      {
        "@@type": "ListItem",
        "position": 3,
        "name": "Сертификаты"
      }
    ]
  },
  "provider": {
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
      "contactType": "customer service",
      "areaServed": "RU",
      "availableLanguage": "Russian"
    },
    "foundingDate": "2014",
    "address": {
      "@@type": "PostalAddress",
      "streetAddress": "{{ config('organization.address.street') }}",
      "addressLocality": "{{ config('organization.address.locality') }}",
      "addressRegion": "{{ config('organization.address.region') }}",
      "postalCode": "{{ config('organization.address.postal_code') }}",
      "addressCountry": "{{ config('organization.address.country') }}"
    }
  }
}
</script>

<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="certificates-page" itemscope itemtype="https://schema.org/CollectionPage">
  <header class="certificates-page__header">
    <h1 class="certificates-page__title" itemprop="name">Сертификаты качества и соответствия</h1>
    <p class="certificates-page__description" itemprop="description">
      Официальные сертификаты качества и соответствия продукции международным стандартам ISO. 
      Подтверждение экспертизы и авторитета компании в области промышленной автоматизации.
    </p>
    
    <!-- E-E-A-T сигналы доверия -->
    <div class="certificates-page__trust-signals">
      <div class="trust-badge">
        <strong>{{ count($certificates) }}</strong> официальных сертификатов
      </div>
      <div class="trust-badge">
        Обновлено: <time datetime="{{ date('Y-m-d') }}">{{ date('d.m.Y') }}</time>
      </div>
      <div class="trust-badge">
        Соответствие стандартам ISO
      </div>
    </div>
  </header>
  
  <div class="certificates-page__content">
    <!-- Сетка сертификатов -->
    <div class="certificates-page__grid" itemprop="mainEntity" itemscope itemtype="https://schema.org/ItemList">
      @foreach($certificates as $certificate)
        <div class="certificates-page__certificate-item" itemprop="itemListElement" itemscope itemtype="https://schema.org/CreativeWork">
          <article class="document-card document-card--certificate" 
                   data-file="{{ asset($certificate['pdf']) }}"
                   data-title="{{ $certificate['title'] }}"
                   data-image="{{ asset($certificate['image']) }}">
            
            <!-- Скрытые микроданные -->
            <meta itemprop="name" content="{{ $certificate['title'] }}">
            <meta itemprop="description" content="{{ $certificate['description'] }}">
            <meta itemprop="url" content="{{ asset($certificate['pdf']) }}">
            <meta itemprop="image" content="{{ asset($certificate['image']) }}">
            <meta itemprop="datePublished" content="{{ $certificate['dateIssued'] }}">
            <meta itemprop="encodingFormat" content="application/pdf">
            <meta itemprop="inLanguage" content="ru">
            <meta itemprop="isAccessibleForFree" content="true">
            
            <div itemprop="author" itemscope itemtype="https://schema.org/Organization">
              <meta itemprop="name" content="{{ $certificate['manufacturer'] }}">
            </div>
            
            <div itemprop="publisher" itemscope itemtype="https://schema.org/Organization">
              <meta itemprop="name" content="{{ config('organization.name') }}">
              <meta itemprop="url" content="{{ config('app.url') }}">
            </div>
            
            <!-- Кнопки действий по центру карточки -->
            <div class="document-card__actions">
              <a class="document-card__button document-card__button_view"
                 href="{{ asset($certificate['pdf']) }}"
                 target="_blank"
                 aria-label="Просмотреть {{ $certificate['title'] }}"
                 title="Просмотреть {{ $certificate['title'] }}"
                 itemprop="url">
                Смотреть
              </a>
              <a class="document-card__button document-card__button_download"
                 href="{{ asset($certificate['pdf']) }}"
                 download="{{ basename($certificate['pdf']) }}"
                 aria-label="Скачать {{ $certificate['title'] }}"
                 title="Скачать {{ $certificate['title'] }}">
                Скачать
              </a>
            </div>
          </article>
          
          <h3 class="certificates-page__certificate-title" itemprop="headline">{{ $certificate['title'] }}</h3>
          <div class="certificate-meta">
            <span class="certificate-manufacturer">{{ $certificate['manufacturer'] }}</span>
            <time class="certificate-date" datetime="{{ $certificate['dateIssued'] }}">{{ date('Y', strtotime($certificate['dateIssued'])) }}</time>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Устанавливаем background изображения для карточек сертификатов
  const certificateCards = document.querySelectorAll('.document-card--certificate[data-image]');
  
  certificateCards.forEach(function(card) {
    const imageUrl = card.getAttribute('data-image');
    if (imageUrl) {
      card.style.setProperty('--certificate-bg', `url('${imageUrl}')`);
    }
  });
});
</script>
@endpush
@endsection