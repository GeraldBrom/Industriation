@extends('layouts.app')

@section('title', 'Сертификаты')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Документация', 'url' => '#documents'],
    ['label' => 'Сертификаты', 'url' => null]
];

// Массив сертификатов
$certificates = [
    [
        'title' => 'Сертификат AIGNEP 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат AIGNEP 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат AIGNEP 2025.pdf'
    ],
    [
        'title' => 'Сертификат Camozi 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат Camozi 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат Camozi 2025.pdf'
    ],
    [
        'title' => 'Сертификат GOETZE 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат GOETZE 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат GOETZE 2025.pdf'
    ],
    [
        'title' => 'Сертификат NBPT 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат NBPT 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат NBPT 2025.pdf'
    ],
    [
        'title' => 'Сертификат TEKO 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат TEKO 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат TEKO 2025.pdf'
    ],
    [
        'title' => 'Сертификат XCPC 2025',
        'image' => 'assets/images/documents/sertificates/Сертификат XCPC 2025.png',
        'pdf' => 'assets/pdf/sertificates/Сертификат XCPC 2025.pdf'
    ]
];
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="certificates-page">
  <header class="certificates-page__header">
    <h1 class="certificates-page__title">Сертификаты</h1>
    <p class="certificates-page__description">
      Официальные сертификаты качества и соответствия продукции международным стандартам
    </p>
  </header>
  
  <div class="certificates-page__content">
    <!-- Сетка сертификатов -->
    <div class="certificates-page__grid">
      @foreach($certificates as $certificate)
        <div class="certificates-page__certificate-item">
          <article class="document-card document-card--certificate" 
                   data-file="{{ asset($certificate['pdf']) }}"
                   data-title="{{ $certificate['title'] }}"
                   data-image="{{ asset($certificate['image']) }}">
            
            <!-- Кнопки действий по центру карточки -->
            <div class="document-card__actions">
              <a class="document-card__button document-card__button_view"
                 href="{{ asset($certificate['pdf']) }}"
                 target="_blank"
                 aria-label="Просмотреть {{ $certificate['title'] }}"
                 title="Просмотреть {{ $certificate['title'] }}">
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
          
          <h3 class="certificates-page__certificate-title">{{ $certificate['title'] }}</h3>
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