@extends('layouts.app')

@section('title', 'Контакты и адреса')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Контакты и адреса', 'url' => null]
];
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="contacts-page">
  <header class="contacts-page__header">
    <h1 class="contacts-page__title">Адреса и телефоны</h1>
  </header>
  
  <div class="contacts-page__content">
    <!-- Контактная информация -->
    <aside class="contacts-page__contact-info">
      <section class="contacts-page__contact-section">
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">Телефон</span>
          <strong class="contacts-page__contact-value">
            <a href="tel:88005507252" class="contacts-page__contact-link">8 800 550-72-52</a>
          </strong>
        </div>
        
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">Электронная почта</span>
          <strong class="contacts-page__contact-value">
            <a href="mailto:info@industriation.ru" class="contacts-page__contact-link">info@industriation.ru</a>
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
        
        <div class="contacts-page__contact-item">
          <span class="contacts-page__contact-label">Адрес офиса и склада</span>
          <strong class="contacts-page__contact-value">
            344029, Ростов-на-Дону,<br>
            ул Менжинского д. 2м
          </strong>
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
          <a href="https://industriation.nccn.ru/rekvizity" class="contacts-page__download-link">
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