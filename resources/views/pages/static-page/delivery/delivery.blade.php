@extends('layouts.app')

@section('title', 'Доставка и оплата')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Доставка', 'url' => null]
];

// Навигация для страницы доставки
$navigation = [
    ['id' => 'order', 'title' => 'Оформление заказа', 'href' => '/order'],
    ['id' => 'payment', 'title' => 'Информация об оплате', 'href' => '/payment'],
    ['id' => 'delivery', 'title' => 'Доставка', 'href' => '/delivery'],
    ['id' => 'for-ul', 'title' => 'Для юридических лиц', 'href' => '/for-ul'],
    ['id' => 'refund', 'title' => 'Возврат товаров', 'href' => '/refund'],
    ['id' => 'personal', 'title' => 'Защита личных данных', 'href' => '/personal'],
    ['id' => 'privacy', 'title' => 'Политика конфиденциальности', 'href' => '/privacy']
];

// Определяем активный элемент (доставка)
$activeItemId = 'delivery';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="delivery-page">
  <header class="delivery-page__header">
    <h1 class="delivery-page__title">Доставка заказов из интернет-магазина</h1>
  </header>
  
  <div class="delivery-page__content">
    <!-- Навигация -->
    <aside class="delivery-page__navigation">
      <x-navigation.navigation-static :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>
    
    <!-- Основной контент -->
    <article class="delivery-page__main-content">
      <h2 class="delivery-page__section-title">Способы доставки</h2>
      
      <section class="delivery-page__method-section">
        <h3 class="delivery-page__method-title">Доставка транспортной компанией по России</h3>
        
        <article class="delivery-page__delivery-type">
          <h4 class="delivery-page__delivery-subtitle">Доставка до терминала</h4>
          <p class="delivery-page__paragraph">
            Отправляем товары по России транспортной компанией Деловые Линии или СДЭК до терминала компании в вашем городе. Также можем отправить груз Почтой России.
          </p>
          <p class="delivery-page__paragraph">
            <strong>Срок доставки</strong> — от 2 до 5 дней с момента отправки.
          </p>
          
          <h5 class="delivery-page__instruction-title">Как оформить заказ:</h5>
          <ol class="delivery-page__instruction-list">
            <li class="delivery-page__instruction-item">При оформлении заказа через Корзину на этапе «Доставка» выберите город доставки.</li>
            <li class="delivery-page__instruction-item">Мы перезвоним вам для подтверждения заказа. Если каких-то данных будет недоставать — уточним у вас.</li>
            <li class="delivery-page__instruction-item">После отправки заказа мы вышлем вам трек-номер, по которому вы сможете отследить статус доставки груза.</li>
            <li class="delivery-page__instruction-item">После прибытия груза на терминал транспортной компании в вашем городе, подготовьте документы для получения и заберите груз с терминала.</li>
          </ol>
          
          <h5 class="delivery-page__instruction-title">Какие данные нужны для отправки груза?</h5>
          <p class="delivery-page__paragraph">
            *Контактное лицо — собственник или представитель компании, который будет получать груз на терминале.
          </p>
          
          <h5 class="delivery-page__instruction-title">Какие документы нужны при получении груза на терминале?</h5>
          <ul class="delivery-page__document-list">
            <li class="delivery-page__document-item">Юридическое лицо</li>
            <li class="delivery-page__document-item">Физическое лицо</li>
            <li class="delivery-page__document-item">Индивидуальный предприниматель (ИП)</li>
          </ul>
        </article>
        
        <article class="delivery-page__delivery-type">
          <h4 class="delivery-page__delivery-subtitle">Доставка до адреса</h4>
          <p class="delivery-page__paragraph">
            Отправляем товары по России транспортной компанией Деловые Линии или СДЭК до вашего офиса, склада или производства. Также можем отправить груз Почтой России.
          </p>
          <p class="delivery-page__paragraph">
            <strong>Срок доставки</strong> — от 2 до 5 дней с момента отправки.
          </p>
          
          <h5 class="delivery-page__instruction-title">Как заказать доставку до адреса:</h5>
          <ol class="delivery-page__instruction-list">
            <li class="delivery-page__instruction-item">При оформлении заказа через Корзину на этапе «Доставка» выберите город доставки. Укажите адрес, по которому нужно доставить товар.</li>
            <li class="delivery-page__instruction-item">Мы перезвоним вам для подтверждения заказа. Если каких-то данных будет недостаточно — уточним у вас.</li>
            <li class="delivery-page__instruction-item">После отправки заказа мы вышлем вам трек-номер, по которому вы сможете отследить статус доставки груза.</li>
            <li class="delivery-page__instruction-item">После прибытия груза на терминал транспортной компании в вашем городе вы получите уведомление. Подготовьте документы для получения груза и ожидайте прибытия машины.</li>
            <li class="delivery-page__instruction-item">Получите груз у экспедитора.</li>
          </ol>
          
          <h5 class="delivery-page__instruction-title">Какие данные нужны для отправки груза?</h5>
          <p class="delivery-page__paragraph">
            *Контактное лицо — представитель компании, который будет получать груз.
          </p>
          
          <h5 class="delivery-page__instruction-title">Какие документы нужны при получении груза?</h5>
          <ul class="delivery-page__document-list">
            <li class="delivery-page__document-item">Юридическое лицо</li>
            <li class="delivery-page__document-item">Физическое лицо</li>
            <li class="delivery-page__document-item">Индивидуальный предприниматель (ИП)</li>
          </ul>
        </article>
      </section>
      
      <section class="delivery-page__method-section">
        <h3 class="delivery-page__method-title">Самовывоз</h3>
        <p class="delivery-page__paragraph">
          Вы можете забрать заказ самостоятельно с нашего склада.
        </p>
        
        <div class="delivery-page__pickup-info">
          <p class="delivery-page__pickup-item">
            <strong>Адрес склада:</strong> 344029, Ростов-на-Дону, ул. Менжинского, д. 2м
          </p>
          <p class="delivery-page__pickup-item">
            <strong>Время работы:</strong> Будни, с 8:00 до 17:00
          </p>
          <p class="delivery-page__pickup-item">
            <strong>Телефон:</strong> 
            <a href="tel:88005507252" class="delivery-page__pickup-link">8 800 550-72-52</a>
          </p>
        </div>
        
        <div class="delivery-page__map-container">
          <a href="https://yandex.ru/maps/39/rostov-na-donu/?utm_medium=mapframe&utm_source=maps" 
             class="delivery-page__map-link delivery-page__map-link--city">
            Ростов‑на‑Дону
          </a>
          <a href="https://yandex.ru/maps/39/rostov-na-donu/house/ulitsa_menzhinskogo_2m/Z0AYcQFhQUUBQFptfX50c39iYA==/?ll=39.763777%2C47.252827&utm_medium=mapframe&utm_source=maps&z=18" 
             class="delivery-page__map-link delivery-page__map-link--address">
            Улица Менжинского, 2М — Яндекс Карты
          </a>
          <iframe 
            class="delivery-page__map-iframe"
            src="https://yandex.ru/map-widget/v1/?ll=39.763777%2C47.252827&mode=whatshere&whatshere%5Bpoint%5D=39.762101%2C47.252879&whatshere%5Bzoom%5D=17&z=18" 
            frameborder="0" 
            allowfullscreen="allowfullscreen"
            title="Карта склада на улице Менжинского, 2М">
          </iframe>
        </div>
        
        <h5 class="delivery-page__instruction-title">Как оформить самовывоз:</h5>
        <ol class="delivery-page__instruction-list">
          <li class="delivery-page__instruction-item">При оформлении заказа выберите способ доставки «Самовывоз»</li>
          <li class="delivery-page__instruction-item">Мы перезвоним для подтверждения заказа и сообщим, когда товар будет готов к выдаче</li>
          <li class="delivery-page__instruction-item">Приезжайте в указанное время с документами для получения товара</li>
        </ol>
        
        <h5 class="delivery-page__instruction-title">Какие документы нужны для получения товара при самовывозе?</h5>
        <ul class="delivery-page__document-list">
          <li class="delivery-page__document-item">
            <strong>Юридическое лицо</strong> — доверенность и документы представителя
          </li>
          <li class="delivery-page__document-item">
            <strong>Физическое лицо</strong> — паспорт
          </li>
          <li class="delivery-page__document-item">
            <strong>Индивидуальный предприниматель</strong> — документы ИП
          </li>
        </ul>
      </section>
    </article>
  </div>
</section>
@endsection