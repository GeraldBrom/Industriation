@extends('layouts.app')

@section('title', 'Реквизиты компании | Промышленная Автоматизация')

@section('meta')
<meta name="description" content="Официальные реквизиты ООО «Промышленная Автоматизация» для оформления документов и заключения договоров.">
<meta name="keywords" content="реквизиты, ООО Промышленная Автоматизация, документы, договоры">
<meta property="og:title" content="Реквизиты компании | Промышленная Автоматизация">
<meta property="og:description" content="Официальные реквизиты ООО «Промышленная Автоматизация» для оформления документов и заключения договоров.">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ route('rekvizity') }}">
<link rel="canonical" href="{{ route('rekvizity') }}">
@endsection

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Документация', 'url' => route('documentation')],
    ['label' => 'Реквизиты', 'url' => null]
];

// Данные реквизитов
$requisites = [
    'title' => 'Реквизиты ООО «Промышленная Автоматизация»',
    'image' => 'assets/images/documents/rekvizity/Реквизиты_ООО_Промышленная_Автоматизация.png',
    'pdf' => 'assets/pdf/rekvizity/Реквизиты_ООО_Промышленная_Автоматизация.pdf'
];
@endphp

@section('content')
<!-- Schema.org разметка для страницы реквизитов -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebPage",
  "name": "Реквизиты компании",
  "description": "Официальные реквизиты ООО «Промышленная Автоматизация»",
  "url": "{{ route('rekvizity') }}",
  "mainEntity": {
    "@@type": "CreativeWork",
    "name": "{{ $requisites['title'] }}",
    "url": "{{ asset($requisites['pdf']) }}",
    "image": "{{ asset($requisites['image']) }}",
    "publisher": {
      "@@type": "Organization",
      "name": "{{ config('organization.name') }}",
      "url": "{{ config('app.url') }}"
    },
    "encodingFormat": "application/pdf",
    "genre": "Реквизиты компании",
    "inLanguage": "ru",
    "isAccessibleForFree": true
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
        "item": "{{ route('documentation') }}"
      },
      {
        "@@type": "ListItem",
        "position": 3,
        "name": "Реквизиты"
      }
    ]
  }
}
</script>

<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="certificates-page" itemscope itemtype="https://schema.org/WebPage">
  <header class="certificates-page__header">
    <h1 class="certificates-page__title" itemprop="name">Реквизиты компании</h1>
  </header>
  
  <div class="certificates-page__content">
    <!-- Сетка с одной карточкой -->
    <div class="certificates-page__grid" style="justify-content: center;">
      <div class="certificates-page__certificate-item" itemprop="mainEntity" itemscope itemtype="https://schema.org/CreativeWork">
        <article class="document-card document-card--certificate" 
                 data-file="{{ asset($requisites['pdf']) }}"
                 data-title="{{ $requisites['title'] }}"
                 data-image="{{ asset($requisites['image']) }}">
          
          <!-- Скрытые микроданные -->
          <meta itemprop="name" content="{{ $requisites['title'] }}">
          <meta itemprop="url" content="{{ asset($requisites['pdf']) }}">
          <meta itemprop="image" content="{{ asset($requisites['image']) }}">
          <meta itemprop="encodingFormat" content="application/pdf">
          <meta itemprop="inLanguage" content="ru">
          <meta itemprop="isAccessibleForFree" content="true">
          
          <div itemprop="publisher" itemscope itemtype="https://schema.org/Organization">
            <meta itemprop="name" content="{{ config('organization.name') }}">
            <meta itemprop="url" content="{{ config('app.url') }}">
          </div>
          
          <!-- Кнопки действий по центру карточки -->
          <div class="document-card__actions">
            <a class="document-card__button document-card__button_view"
               href="{{ asset($requisites['pdf']) }}"
               target="_blank"
               aria-label="Просмотреть {{ $requisites['title'] }}"
               title="Просмотреть {{ $requisites['title'] }}"
               itemprop="url">
              Смотреть
            </a>
            <a class="document-card__button document-card__button_download"
               href="{{ asset($requisites['pdf']) }}"
               download="{{ basename($requisites['pdf']) }}"
               aria-label="Скачать {{ $requisites['title'] }}"
               title="Скачать {{ $requisites['title'] }}">
              Скачать
            </a>
          </div>
        </article>
        
        <h3 class="certificates-page__certificate-title" itemprop="headline">{{ $requisites['title'] }}</h3>
      </div>
    </div>
  </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Устанавливаем background изображения для карточки реквизитов
  const requisitesCard = document.querySelector('.document-card--certificate[data-image]');
  
  if (requisitesCard) {
    const imageUrl = requisitesCard.getAttribute('data-image');
    if (imageUrl) {
      requisitesCard.style.setProperty('--certificate-bg', `url('${imageUrl}')`);
    }
  }
});
</script>
@endpush
@endsection