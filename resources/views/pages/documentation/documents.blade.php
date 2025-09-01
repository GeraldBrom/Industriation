@extends('layouts.app')

@section('title', $title . ' | Промышленная Автоматизация')

@section('meta')
<meta name="description" content="{{ $description }}">
<meta name="keywords" content="документация, {{ strtolower($title) }}, промышленная автоматизация">
<meta property="og:title" content="{{ $title }} | Промышленная Автоматизация">
<meta property="og:description" content="{{ $description }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ url()->current() }}">
@endsection

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="documents-page" itemscope itemtype="https://schema.org/CollectionPage">
  <header class="documents-page__header">
    <h1 class="documents-page__title" itemprop="name">{{ $title }}</h1> 
  </header>
  
  <div class="documents-page__content">
    @if(count($documents) > 0)
      <!-- Сетка документов -->
      <div class="documents-page__grid" itemprop="mainEntity" itemscope itemtype="https://schema.org/ItemList">
        @foreach($documents as $document)
          <div class="documents-page__document-item" itemprop="itemListElement" itemscope itemtype="https://schema.org/CreativeWork">
            <article class="document-card document-card--{{ $type }}" 
                     @if($document['pdf'])
                       data-file="{{ asset($document['pdf']) }}"
                     @endif
                     data-title="{{ $document['title'] }}"
                     data-image="{{ asset($document['image']) }}">
              
              <!-- Скрытые микроданные -->
              <meta itemprop="name" content="{{ $document['title'] }}">
              <meta itemprop="description" content="{{ $document['description'] }}">
              @if($document['pdf'])
                <meta itemprop="url" content="{{ asset($document['pdf']) }}">
                <meta itemprop="encodingFormat" content="application/pdf">
              @endif
              <meta itemprop="image" content="{{ asset($document['image']) }}">
              <meta itemprop="inLanguage" content="ru">
              <meta itemprop="isAccessibleForFree" content="true">
              
              <!-- Кнопки действий по центру карточки -->
              <div class="document-card__actions">
                @if($document['pdf'])
                  <a class="document-card__button document-card__button_view"
                     href="{{ asset($document['pdf']) }}"
                     target="_blank"
                     aria-label="Просмотреть {{ $document['title'] }}"
                     title="Просмотреть {{ $document['title'] }}"
                     itemprop="url">
                    Смотреть
                  </a>
                  <a class="document-card__button document-card__button_download"
                     href="{{ asset($document['pdf']) }}"
                     download="{{ basename($document['pdf']) }}"
                     aria-label="Скачать {{ $document['title'] }}"
                     title="Скачать {{ $document['title'] }}">
                    Скачать
                  </a>
                @elseif(isset($document['external_link']))
                  <a class="document-card__button document-card__button_view"
                     href="{{ $document['external_link'] }}"
                     aria-label="Перейти к {{ $document['title'] }}"
                     title="Перейти к {{ $document['title'] }}"
                     itemprop="url">
                    Перейти
                  </a>
                @else
                  <span class="document-card__button document-card__button_disabled">
                    Скоро будет доступен
                  </span>
                @endif
              </div>
            </article>
            
            <h3 class="documents-page__document-title" itemprop="headline">{{ $document['title'] }}</h3>
          </div>
        @endforeach
      </div>
    @else
      <div class="documents-page__empty">
        <p>В данном разделе пока нет документов.</p>
        <a href="{{ route('documentation') }}" class="btn btn--primary">Вернуться к документации</a>
      </div>
    @endif
  </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Устанавливаем background изображения для карточек документов
  const documentCards = document.querySelectorAll('.document-card[data-image]');
  
  documentCards.forEach(function(card) {
    const imageUrl = card.getAttribute('data-image');
    if (imageUrl) {
      card.style.setProperty('--document-bg', `url('${imageUrl}')`);
    }
  });
});
</script>
@endpush
@endsection
