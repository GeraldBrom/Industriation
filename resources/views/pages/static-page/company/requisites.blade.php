@extends('layouts.app')

@section('title', 'Реквизиты')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Документация', 'url' => '#documents'],
    ['label' => 'Реквизиты', 'url' => null]
];

@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="requisites-page">
  <header class="requisites-page__header">
    <h1 class="requisites-page__title">Реквизиты</h1>
  </header>
  
  <div class="requisites-page__content">
    <!-- Основной контент -->
    <article class="requisites-page__main-content">
      <section id="requisites" class="requisites-page__documentation">
        <div class="requisites-page__document-container">
          <div class="requisites-page__document-info">
            <h2 class="requisites-page__document-title">Реквизиты ООО «Промышленная Автоматизация»</h2>
            <p class="requisites-page__document-description">
              Официальные реквизиты компании для оформления документов и заключения договоров.
            </p>
          </div>
          
          <!-- Карточка документа с background изображением -->
           <div class="requisites-page__document-card">
             <article class="document-card document-card--requisites" 
                      data-file="{{ asset('assets/pdf/rekvizity/Реквизиты_ООО_Промышленная_Автоматизация.pdf') }}"
                      data-title="Реквизиты ООО Промышленная Автоматизация">
              
              <!-- Кнопки действий по центру карточки -->
              <div class="document-card__actions">
                <a class="document-card__button document-card__button_view"
                   href="{{ asset('assets/pdf/rekvizity/Реквизиты_ООО_Промышленная_Автоматизация.pdf') }}"
                   target="_blank"
                   aria-label="Просмотреть реквизиты ООО Промышленная Автоматизация"
                   title="Просмотреть реквизиты ООО Промышленная Автоматизация">
                  Смотреть
                </a>
                <a class="document-card__button document-card__button_download"
                   href="{{ asset('assets/pdf/rekvizity/Реквизиты_ООО_Промышленная_Автоматизация.pdf') }}"
                   download="Реквизиты_ООО_Промышленная_Автоматизация.pdf"
                   aria-label="Скачать реквизиты ООО Промышленная Автоматизация"
                   title="Скачать реквизиты ООО Промышленная Автоматизация">
                  Скачать
                </a>
              </div>
            </article>
          </div>
        </div>
      </section>
    </article>
  </div>
</section>
@endsection