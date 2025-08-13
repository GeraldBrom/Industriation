@extends('layouts.app')

@section('title', 'Информация для юридических лиц')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Для юридических лиц', 'url' => null]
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

// Определяем активный элемент (для юридических лиц)
$activeItemId = 'legal';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="inc-page">
  <header class="inc-page__header">
    <h1 class="inc-page__title">Информация для юридических лиц</h1>
  </header>

  <div class="inc-page__content">
    <!-- Навигация -->
    <aside class="inc-page__navigation">
      <x-navigation.navigation-static :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>

    <!-- Основной контент -->
    <article class="inc-page__main-content">
      <section class="legal-info-content">
        <section class="legal-info-content__section">
          <p class="legal-info-content__intro">
            <strong>Компании и ИП могут заказывать товары и оплачивать их по безналичному расчету. Если вы - представитель или собственник компании, можете сделать заказ несколькими способами:</strong>
          </p>
          
          <article class="order-method">
            <h2 class="order-method__title">1. Через корзину</h2>
            <p class="order-method__description">
              Выберите нужный товар, добавьте его в Корзину, зарегистрируйтесь и начните оформлять заказ. На этапе выбора способа оплаты выберите "Безналичный расчет для юридических лиц"
            </p>
            <figure class="order-method__image">
              <img 
                src="https://industriation.nccn.ru/storage/tinymce/IULlC7AgMvasWEwyNHEdhtqAsGZI6iDikAyGJK2r.png" 
                alt="Оплата" 
                class="order-method__img"
                width="917">
            </figure>
          </article>

          <article class="order-method">
            <h2 class="order-method__title">2. Через почту</h2>
            <p class="order-method__description">
              Отправьте заявку на почту 
              <a href="mailto:info@industriation.ru" class="legal-info-content__link">info@industriation.ru</a>, 
              укажите перечень товаров, которые вам нужны, а также реквизиты компании. Мы подберём оборудование и выставим вам счёт.
            </p>
          </article>

          <article class="order-method">
            <h2 class="order-method__title">3. По телефону</h2>
            <p class="order-method__description">
              Позвоните нам по бесплатному телефону 
              <a href="tel:88005507252" class="legal-info-content__link">8 800 550-72-52</a>
            </p>
            <ol class="order-method__steps">
              <li>Сообщите менеджеру, какой товар вам нужен.</li>
              <li>Назовите ваше ФИО, контактный телефон и желаемый способ доставки</li>
              <li>После оформления заказа мы сообщим вам номер заказа и вышлем счёт на оплату</li>
            </ol>
          </article>

          <section class="advantages-section">
            <h2 class="advantages-section__title">Преимущества для юридических лиц:</h2>
            <ul class="advantages-section__list">
              <li>Готовим полный пакет документов (договора, спецификации, приложения, счета, УПД, сертификаты на продукцию).</li>
              <li>Принимаем участие в тендерах;</li>
              <li>Работаем с основными транспортными компаниями — СДЭК, Деловые Линии.</li>
              <li>Доставляем оборудование и комплектующие по всей России</li>
              <li>Делаем комплексные поставки оборудования под нужды предприятий;</li>
              <li>Изготовляем специзделия по индивидуальным заказам;</li>
              <li>Принимаем оплату по безналичному расчету или банковской картой;</li>
              <li>Предоставляем возможность оплаты 50/50</li>
            </ul>
          </section>
        </section>
      </section>
    </article>
  </div>
</section>
@endsection