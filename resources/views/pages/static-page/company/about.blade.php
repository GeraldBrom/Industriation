@extends('layouts.app')

@section('title', 'О компании - Промышленная Автоматизация | Официальный поставщик')

@section('description', 'О компании Промышленная Автоматизация - интернет-магазин промышленного оборудования с более чем 10-летним опытом. Официальный поставщик Festo, Camozzi, SMC. Более 450 тысяч товаров в наличии.')

@section('keywords', 'о компании, промышленная автоматизация, официальный поставщик, Festo, Camozzi, SMC, промышленное оборудование, 10 лет опыта')

@section('og_title', 'О компании - Промышленная Автоматизация')
@section('og_description', 'Интернет-магазин промышленного оборудования с более чем 10-летним опытом работы. Официальный поставщик ведущих брендов.')
@section('og_type', 'article')

@section('voice_intent', 'о компании промышленная автоматизация, кто такие, сколько лет работает')
@section('question_answer', 'Что за компания Промышленная Автоматизация? Интернет-магазин промышленного оборудования с более чем 10 лет опыта, официальный поставщик Festo, Camozzi, SMC.')

@section('expertise', 'Промышленная автоматизация, официальный поставщик промышленного оборудования, 10+ лет опыта')
@section('trustworthiness', 'Официальный поставщик Festo, Camozzi, SMC с 10+ летним опытом работы')

@push('structured_data')
{{-- Organization Schema для страницы О компании --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Organization",
  "@@id": "{{ url('/') }}/#organization",
  "name": "{{ config('organization.name') }}",
  "legalName": "{{ config('organization.legal_name') }}",
  "url": "{{ url('/') }}",
  "foundingDate": "2013",
  "description": "Интернет-магазин промышленного оборудования с более чем 10-летним опытом работы. Официальный поставщик ведущих брендов промышленной автоматизации.",
  "slogan": "Решаем вопросы промышленной автоматизации быстро и качественно",
  "numberOfEmployees": "10-50",
  "knowsAbout": [
    "Промышленная автоматизация",
    "Пневматическое оборудование",
    "Запорная арматура", 
    "Контрольно-измерительное оборудование",
    "Подшипники",
    "Гидравлическое оборудование"
  ],
  "logo": {
    "@@type": "ImageObject",
    "url": "{{ asset(config('organization.logo.url')) }}",
    "width": "{{ config('organization.logo.width') }}",
    "height": "{{ config('organization.logo.height') }}"
  },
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
    "contactType": "customer service",
    "availableLanguage": "Russian",
    "areaServed": "RU"
  },
  "hasOfferCatalog": {
    "@@type": "OfferCatalog",
    "name": "Каталог промышленного оборудования",
    "description": "Более 450 тысяч товаров для промышленной автоматизации",
    "numberOfItems": "450000+"
  },
  "brand": [
    {
      "@@type": "Brand",
      "name": "Festo"
    },
    {
      "@@type": "Brand", 
      "name": "Camozzi"
    },
    {
      "@@type": "Brand",
      "name": "SMC"
    }
  ],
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

{{-- FAQ Schema для голосового поиска --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    {
      "@@type": "Question",
      "name": "Сколько лет работает компания Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Компания Промышленная Автоматизация работает более 10 лет, с 2013 года. За это время мы накопили огромный опыт в области промышленной автоматизации."
      }
    },
    {
      "@@type": "Question",
      "name": "Сколько товаров в каталоге Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "В нашем каталоге более 450 тысяч товаров для промышленной автоматизации от ведущих мировых брендов."
      }
    },
    {
      "@@type": "Question",
      "name": "Какие бренды представлены в Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Мы официальный поставщик таких брендов как Festo, Camozzi, SMC, E.MC, AirTAC, Pneumax, Genebre, Zetkama, Danfoss, Siemens, Omron, SKF, NSK, Bosch Rexroth и многих других."
      }
    },
    {
      "@@type": "Question",
      "name": "Где находится компания Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Юридический адрес нашей компании: 344029, г. Ростов-на-Дону, ул Менжинского, д. 2м. Доставку товаров осуществляем по всей России."
      }
    },
    {
      "@@type": "Question",
      "name": "Какое оборудование продает Промышленная Автоматизация?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Мы продаем пневматическое оборудование, запорную и регулирующую арматуру, контрольно-измерительное оборудование, подшипники, детали и узлы машин, гидравлическое оборудование."
      }
    }
  ]
}
</script>

{{-- AboutPage Schema --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "AboutPage",
  "@@id": "{{ request()->url() }}",
  "name": "О компании - Промышленная Автоматизация", 
  "description": "Информация о компании Промышленная Автоматизация - интернет-магазине промышленного оборудования",
  "url": "{{ request()->url() }}",
  "mainEntity": {
    "@@id": "{{ url('/') }}/#organization"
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
        "name": "О компании",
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
    ['label' => 'О компании', 'url' => null]
];

$navigation = [
    ['id' => 'about', 'title' => 'О компании', 'href' => '/about'],
    ['id' => 'contacts', 'title' => 'Адреса и телефоны', 'href' => '/contacts'],
    ['id' => 'requisites', 'title' => 'Реквизиты', 'href' => '/rekvizity'],
    ['id' => 'certificates', 'title' => 'Сертификаты', 'href' => '/sertificates'],
];

// Определяем активный элемент (по умолчанию "О компании")
$activeItemId = 'about';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="about-page" itemscope itemtype="https://schema.org/Organization">
  <header class="about-page__header">
    <h1 class="about-page__title" itemprop="name">О компании {{ config('organization.name') }}</h1>
    
    {{-- Скрытые данные для голосового поиска --}}
    <div class="visually-hidden" aria-hidden="true">
      <span itemprop="alternateName">Промышленная Автоматизация</span>
      <span itemprop="alternateName">Интернет-магазин промышленного оборудования</span>
      <meta itemprop="foundingDate" content="2013">
      <meta itemprop="numberOfEmployees" content="10-50">
      <span itemprop="slogan">Решаем вопросы промышленной автоматизации быстро и качественно</span>
    </div>
  </header>
  
  <div class="about-page__content">
    <!-- Навигация -->
    <aside class="about-page__navigation">
      <x-navigation.navigation-static :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>
    
    <!-- Основной контент -->
    <article class="about-page__main-content">
      <section id="about" class="about-page__description">
        <p class="about-page__paragraph" itemprop="description">
          «<span itemprop="legalName">Промышленная Автоматизация</span>» — интернет-магазин промышленного оборудования, который сочетает в себе огромный ассортимент, удобную структуру поиска и более <strong>10 лет работы</strong> для обеспечения автоматизации технологических процессов.
        </p>
        
        <p class="about-page__paragraph">
          Для нас важны время, доверие и комфорт наших клиентов, именно поэтому система выстроена таким образом, чтобы коммуникация осуществлялась с одним сотрудником, который имеет технические знания и может закрыть все вопросы, возникающие в процессе сотрудничества.
        </p>
        
        <p class="about-page__paragraph">
          Помогаем заводам и предприятиям решать вопросы поставки комплектующих и запасных частей, создания и модернизации технических решений для обеспечения производственного процесса.
        </p>
        
        <p class="about-page__paragraph">
          В нашем каталоге Вы сможете найти более <strong itemprop="numberOfProducts">450 тысяч товаров</strong>:
        </p>
        
        <ul class="about-page__product-list" itemprop="hasOfferCatalog" itemscope itemtype="https://schema.org/OfferCatalog">
          <meta itemprop="name" content="Каталог промышленного оборудования">
          <meta itemprop="numberOfItems" content="450000+">
          
          <li class="about-page__product-item">Пневматическое оборудование <strong>Festo, Camozzi, SMC</strong>, E.MC, AirTAC, Pneumax.</li>
          <li class="about-page__product-item">Запорная и регулирующая арматура <strong>Genebre, Zetkama, Danfoss</strong>, Rushwork.</li>
          <li class="about-page__product-item">Контрольно-измерительное оборудование <strong>Siemens, Omron</strong>.</li>
          <li class="about-page__product-item">Подшипники <strong>SKF, NSK, FAG</strong>, ISB, TECHNIX.</li>
          <li class="about-page__product-item">Общие детали и узлы машин Sati, Fluro, PIZZIRANI, Chiaravalli.</li>
          <li class="about-page__product-item">Гидравлическое оборудование <strong>Bosch Rexroth</strong>, DIXON, DUPLOMATIC MS S.p.a.</li>
        </ul>
        
        <p class="about-page__paragraph">
          Благодаря большому количеству направлений и брендов, мы поможем Вам закрыть потребность предприятия в одном месте, исключив необходимость отслеживания большого количества заказов.
        </p>
        
        <p class="about-page__paragraph">
          Доставку товаров осуществляем по всей России.
        </p>
        
        <p class="about-page__paragraph">
          Обращайтесь к нам, мы решим ваши вопросы быстро и качественно!
        </p>
      </section>
      
      <section id="requisites" class="about-page__requisites">
        <h2 class="about-page__section-title">Наши реквизиты</h2>
        
        <dl class="about-page__requisites-list">
          <dt class="about-page__requisites-term">Наименование:</dt>
          <dd class="about-page__requisites-definition">ООО «Промышленная Автоматизация»</dd>
          
          <dt class="about-page__requisites-term">Юридический адрес:</dt>
          <dd class="about-page__requisites-definition">344029, г. Ростов-на-Дону, ул Менжинского, д. 2м</dd>
          
          <dt class="about-page__requisites-term">ИНН:</dt>
          <dd class="about-page__requisites-definition">7723901680</dd>
          
          <dt class="about-page__requisites-term">ОГРН:</dt>
          <dd class="about-page__requisites-definition">1147746257251</dd>
          
          <dt class="about-page__requisites-term">КПП:</dt>
          <dd class="about-page__requisites-definition">616601001</dd>
          
          <dt class="about-page__requisites-term">Наименование банка:</dt>
          <dd class="about-page__requisites-definition">ПАО "Сбербанк России" г. Москва</dd>
          
          <dt class="about-page__requisites-term">БИК:</dt>
          <dd class="about-page__requisites-definition">044525225</dd>
          
          <dt class="about-page__requisites-term">Расчетный счет:</dt>
          <dd class="about-page__requisites-definition">40702810340000010964</dd>
        </dl>
      </section>
    </article>
  </div>
</section>
@endsection