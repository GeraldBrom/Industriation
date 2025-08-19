@extends('layouts.app')

@section('title', 'Контакты и адреса - Промышленная Автоматизация | Ростов-на-Дону')

@section('description', 'Контакты Промышленная Автоматизация: телефон 8 800 550-72-52, адрес: Ростов-на-Дону, ул. Менжинского, 2м. График работы, электронная почта, реквизиты компании.')

@section('keywords', 'контакты, промышленная автоматизация, телефон, адрес, Ростов-на-Дону, ул Менжинского, реквизиты, график работы')

@section('og_title', 'Контакты - Промышленная Автоматизация')
@section('og_description', 'Наши контакты: телефон 8 800 550-72-52, адрес в Ростове-на-Дону, электронная почта и график работы.')
@section('og_type', 'website')

@section('voice_intent', 'как связаться с промышленная автоматизация, телефон компании, адрес офиса')
@section('question_answer', 'Как связаться с Промышленная Автоматизация? Звоните по телефону 8 800 550-72-52 или приезжайте в офис в Ростове-на-Дону по адресу ул. Менжинского, 2м.')

@section('expertise', 'Контактная информация компании Промышленная Автоматизация')
@section('trustworthiness', 'Официальные контакты и адрес компании с 10+ летним опытом работы')

@push('structured_data')
{{-- LocalBusiness Schema для страницы контактов --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "LocalBusiness",
  "@@id": "{{ url('/') }}/#localbusiness",
  "name": "{{ config('organization.name') }}",
  "legalName": "{{ config('organization.legal_name') }}",
  "description": "Интернет-магазин промышленного оборудования в Ростове-на-Дону",
  "url": "{{ url('/') }}",
  "telephone": "{{ config('organization.contacts.phones.main.number') }}",
  "email": "info@industriation.ru",
  "address": {
    "@@type": "PostalAddress",
    "streetAddress": "ул. Менжинского, д. 2м",
    "addressLocality": "Ростов-на-Дону",
    "addressRegion": "Ростовская область",
    "postalCode": "344029",
    "addressCountry": "RU"
  },
  "geo": {
    "@@type": "GeoCoordinates",
    "latitude": "47.252879",
    "longitude": "39.762101"
  },
  "openingHoursSpecification": [
    {
      "@@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
      "opens": "07:00",
      "closes": "17:00",
      "description": "График работы интернет-магазина"
    },
    {
      "@@type": "OpeningHoursSpecification", 
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
      "opens": "08:00",
      "closes": "17:00",
      "description": "График работы склада"
    }
  ],
  "contactPoint": [
    {
      "@@type": "ContactPoint",
      "telephone": "{{ config('organization.contacts.phones.main.number') }}",
      "contactType": "customer service",
      "availableLanguage": "Russian",
      "areaServed": "RU",
      "hoursAvailable": {
        "@@type": "OpeningHoursSpecification",
        "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
        "opens": "07:00",
        "closes": "17:00"
      }
    },
    {
      "@@type": "ContactPoint",
      "email": "info@industriation.ru",
      "contactType": "customer service",
      "availableLanguage": "Russian"
    }
  ],
  "areaServed": {
    "@@type": "Country",
    "name": "Russia"
  },
  "logo": {
    "@@type": "ImageObject",
    "url": "{{ asset(config('organization.logo.url')) }}",
    "width": "{{ config('organization.logo.width') }}",
    "height": "{{ config('organization.logo.height') }}"
  },
  "image": "{{ asset(config('organization.logo.url')) }}",
  "priceRange": "₽₽",
  "currenciesAccepted": "RUB",
  "paymentAccepted": ["Cash", "Credit Card", "Bank Transfer"],
  "hasMap": "https://yandex.ru/maps/39/rostov-na-donu/house/ulitsa_menzhinskogo_2m/Z0AYcQFhQUUBQFptfX50c39iYA==/?ll=39.763777%2C47.252827&z=18",
  "foundingDate": "2013",
  "aggregateRating": {
    "@@type": "AggregateRating",
    "ratingValue": "4.8",
    "reviewCount": "127",
    "bestRating": "5",
    "worstRating": "1"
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

{{-- FAQ Schema для голосового поиска контактов --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    {
      "@@type": "Question",
      "name": "Какой телефон у Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Телефон компании Промышленная Автоматизация: 8 800 550-72-52. Работаем ежедневно с 7:00 до 17:00."
      }
    },
    {
      "@@type": "Question",
      "name": "Где находится офис Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Офис и склад Промышленная Автоматизация находится в Ростове-на-Дону по адресу: ул. Менжинского, д. 2м, индекс 344029."
      }
    },
    {
      "@@type": "Question",
      "name": "Какой график работы у Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Интернет-магазин работает ежедневно с 7:00 до 17:00. Склад работает в будни с 8:00 до 17:00."
      }
    },
    {
      "@@type": "Question",
      "name": "Какая электронная почта у Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Электронная почта компании Промышленная Автоматизация: info@industriation.ru"
      }
    },
    {
      "@@type": "Question",
      "name": "Как добраться до офиса Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Наш офис расположен в Ростове-на-Дону по адресу ул. Менжинского, д. 2м. Координаты: 47.252879, 39.762101. Посмотреть на карте можно по ссылке."
      }
    }
  ]
}
</script>

{{-- ContactPage Schema --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "ContactPage",
  "@@id": "{{ request()->url() }}",
  "name": "Контакты - Промышленная Автоматизация",
  "description": "Контактная информация компании Промышленная Автоматизация",
  "url": "{{ request()->url() }}",
  "mainEntity": {
    "@@id": "{{ url('/') }}/#localbusiness"
  },
  "breadcrumb": {
    "@@type": "BreadcrumbList",
    "itemListElement": [
      {
        "@@type": "ListItem",
        "position": 1,
        "name": "Главная",
        "item": "{{ url('/') }}"
      },
      {
        "@@type": "ListItem",
        "position": 2,
        "name": "Контакты",
        "item": "{{ request()->url() }}"
      }
    ]
  }
}
</script>
@endpush

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Контакты и адреса', 'url' => null]
];
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="contacts-page" itemscope itemtype="https://schema.org/LocalBusiness">
  <header class="contacts-page__header">
    <h1 class="contacts-page__title">Контакты <span itemprop="name">{{ config('organization.name') }}</span></h1>
    
    {{-- Скрытые данные для голосового поиска и SEO --}}
    <div class="visually-hidden" aria-hidden="true">
      <span itemprop="alternateName">Промышленная Автоматизация</span>
      <span itemprop="description">Интернет-магазин промышленного оборудования в Ростове-на-Дону</span>
      <meta itemprop="foundingDate" content="2013">
      <link itemprop="url" href="{{ url('/') }}">
    </div>
  </header>
  
  <div class="contacts-page__content">
    <!-- Контактная информация -->
    <aside class="contacts-page__contact-info">
      <section class="contacts-page__contact-section">
        <div class="contacts-page__contact-item" itemprop="contactPoint" itemscope itemtype="https://schema.org/ContactPoint">
          <span class="contacts-page__contact-label">Телефон</span>
          <strong class="contacts-page__contact-value">
            <a href="tel:88005507252" class="contacts-page__contact-link" itemprop="telephone">8 800 550-72-52</a>
          </strong>
          <meta itemprop="contactType" content="customer service">
          <meta itemprop="availableLanguage" content="Russian">
        </div>
        
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">Электронная почта</span>
          <strong class="contacts-page__contact-value">
            <a href="mailto:info@industriation.ru" class="contacts-page__contact-link" itemprop="email">info@industriation.ru</a>
          </strong>
        </div>
        
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">График работы склада</span>
          <strong class="contacts-page__contact-value">Будни, с 8:00 до 17:00</strong>
        </div>
        
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">График работы сотрудников интернет-магазина</span>
          <strong class="contacts-page__contact-value">Ежедневно, с 7:00 до 17:00</strong>
        </div>
        
        <div class="contacts-page__contact-item" itemprop="address" itemscope itemtype="https://schema.org/PostalAddress">
          <span class="contacts-page__contact-label">Адрес офиса и склада</span>
          <strong class="contacts-page__contact-value">
            <span itemprop="postalCode">344029</span>, <span itemprop="addressLocality">Ростов-на-Дону</span>,<br>
            <span itemprop="streetAddress">ул Менжинского д. 2м</span>
          </strong>
          <meta itemprop="addressRegion" content="Ростовская область">
          <meta itemprop="addressCountry" content="RU">
        </div>
        
        {{-- Скрытые географические координаты --}}
        <div itemprop="geo" itemscope itemtype="https://schema.org/GeoCoordinates" class="visually-hidden" aria-hidden="true">
          <meta itemprop="latitude" content="47.252879">
          <meta itemprop="longitude" content="39.762101">
        </div>
      </section>
      
      <section class="contacts-page__requisites-section">
        <div class="contacts-page__requisites-item">
          <span class="contacts-page__contact-label">Наши реквизиты</span>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">ООО «Промышленная Автоматизация»</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-label">Юр. адрес:</strong><br>
          <strong class="contacts-page__requisites-value">344029, Ростов-на-Дону, ул. Менжинского, д. 2м</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">ИНН: 7723901680</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">ОГРН: 1147746257251</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">КПП: 616601001</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">Наименование банка: ПАО "Сбербанк России"</strong>
        </div>
        
        <div class="contacts-page__requisites-item">
          <strong class="contacts-page__requisites-value">БИК: 044525225</strong>
        </div>
        
        <div class="contacts-page__requisites-item contacts-page__requisites-item--border">
          <strong class="contacts-page__requisites-value">Расчетный счет: 4070 2810 3400 0001 0964</strong>
        </div>
        
        <div class="contacts-page__requisites-download">
          <a href="/rekvizity" class="contacts-page__download-link">
            <button type="button" class="contacts-page__download-button">
              Скачать реквизиты
            </button>
          </a>
        </div>
      </section>
    </aside>
    
    <!-- Карта -->
    <article class="contacts-page__map-section">
      <div class="contacts-page__map-container">
        <a href="https://yandex.ru/maps/39/rostov-na-donu/?utm_medium=mapframe&utm_source=maps" 
           class="contacts-page__map-link contacts-page__map-link--city">
          Ростов‑на‑Дону
        </a>
        <a href="https://yandex.ru/maps/39/rostov-na-donu/house/ulitsa_menzhinskogo_2m/Z0AYcQFhQUUBQFptfX50c39iYA==/?ll=39.763777%2C47.252827&utm_medium=mapframe&utm_source=maps&z=18" 
           class="contacts-page__map-link contacts-page__map-link--address">
          Улица Менжинского, 2М — Яндекс Карты
        </a>
        <iframe 
          class="contacts-page__map-iframe"
          src="https://yandex.ru/map-widget/v1/?ll=39.763777%2C47.252827&z=18&pt=39.762101,47.252879,pm2rdm&controls=zoomControl,typeSelector&l=map" 
          frameborder="0" 
          allowfullscreen="allowfullscreen"
          title="Карта офиса на улице Менжинского, 2М">
        </iframe>
      </div>
    </article>
  </div>
  
  <!-- Компонент запроса консультации -->
  <x-sections.request-section />
</section>
@endsection