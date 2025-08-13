@extends('layouts.app')

@section('title', 'Информация об оплате')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Информация об оплате', 'url' => null]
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

// Определяем активный элемент (для информации об оплате)
$activeItemId = 'payment';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="payment-page">
  <header class="payment-page__header">
    <h1 class="payment-page__title">Информация об оплате</h1>
  </header>

  <div class="payment-page__content">
    <!-- Навигация -->
    <aside class="payment-page__navigation">
      <x-navigation.navigation-static :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>

    <!-- Основной контент -->
    <article class="payment-page__main-content">
      <section class="payment-content">
        <section class="payment-content__section">
          <h2 class="payment-content__section-title">Способы оплаты</h2>
          
          <article class="payment-method">
            <h3 class="payment-method__title">Банковской картой</h3>
            <p class="payment-method__description">
              Онлайн-оплата или оплата при получении. Оплатить можно с помощью карт VISA, MasterCard или МИР.
            </p>
            
            <ul class="payment-method__benefits">
              <li>Безопасный платеж</li>
              <li>Нет комиссий</li>
              <li>Быстро и удобно</li>
              <li>Начинаем комплектовать ваш заказ сразу после подтверждения оплаты</li>
            </ul>

            <h4 class="payment-method__subtitle">Возможные способы доставки.</h4>
            <ul class="payment-method__delivery-options">
              <li>Доставка транспортной компанией до терминала или по адресу.</li>
              <li>Самовывоз со склада.</li>
            </ul>

            <section class="payment-method__subsection">
              <h4 class="payment-method__subtitle">Оплата онлайн на сайте</h4>
              <p class="payment-method__description">
                Оплата заказа производится через платежный шлюз ОАО «Сбербанк Россия» при оформлении заказа.
              </p>
              <p class="payment-method__description">
                На этапе выбора способа оплаты выберите «Оплата онлайн банковской картой на сайте.
              </p>
              <figure class="payment-method__image">
                <img 
                  src="assets/images/payment.png" 
                  alt="Выбор оплаты онлайн банковской картой" 
                  class="payment-method__img">
              </figure>
              <p class="payment-method__description">
                После нажатия на кнопку «Оформить заказ» вас перенаправит на платежный шлюз Сбербанка. Введите данные карты и подтвердите платеж.
              </p>
            </section>

            <section class="payment-method__subsection">
              <h4 class="payment-method__subtitle">При самовывозе</h4>
              <p class="payment-method__description">
                Вы приезжаете на наш склад, оплачиваете заказ при помощи мобильного банковского терминала и забираете товар.
              </p>

              <div class="payment-method__notice">
                <p class="payment-method__notice-text">
                  <span class="payment-method__notice-highlight">Обратите внимание!</span> 
                  Если вам нужны заказные позиции, которых нет в наличии на складах, потребуется предоплата в размере 100% от суммы заказа.
                </p>
              </div>

              <p class="payment-method__description">
                При выборе способа доставки выберите «Самовывоз», а затем — адрес нужного склада:
              </p>
              <p class="payment-method__description">
                На этапе «Оплата» выберите «Наличными или банковской картой в офисе:
              </p>
              <p class="payment-method__description">
                После оформления заказа мы свяжемся с вами и сообщим, когда можно будет приехать за товаром.
              </p>
            </section>
          </article>

          <article class="payment-method">
            <h3 class="payment-method__title">Безналичный расчет</h3>
            <p class="payment-method__description">
              Юридические лица (организации с формой собственности и ИП) могут оплачивать заказы по безналичному расчету — путем перечисления денежных средств с расчетного счета покупателя на расчетный счет ООО «Промышленная автоматизация».
            </p>

            <h4 class="payment-method__subtitle">Возможные способы доставки</h4>
            <ul class="payment-method__delivery-options">
              <li>Доставка транспортной компанией до терминала или по адресу.</li>
              <li>Самовывоз со склада.</li>
            </ul>

            <section class="payment-method__subsection">
              <h4 class="payment-method__subtitle">Как оплатить по безналу?</h4>
              <p class="payment-method__description">
                1. Добавьте товар в Корзину и укажите контактные данные для оформления заказа. На этапе выбора способа оплаты выберите «Безналичный расчет для юридических лиц.
              </p>

              <h5 class="payment-method__subsubtitle">Укажите данные компании:</h5>
              <ul class="payment-method__company-data">
                <li>ИНН;</li>
                <li>полное наименование организации или ИП;</li>
                <li>юридический адрес;</li>
              </ul>

              <p class="payment-method__description">
                Также вы можете прикрепить реквизиты компании файлом.
              </p>
              <p class="payment-method__description">
                После оформления заказа на вашу электронную почту придет письмо со сформированным счетом на оплату.
              </p>

              <div class="payment-method__notice">
                <p class="payment-method__notice-text">
                  <span class="payment-method__notice-highlight">Обратите внимание!</span> 
                  При оплате указывайте номер счета полностью — это поможет избежать ошибок при идентификации платежа и ускорит формирование заказа.
                </p>
                <p class="payment-method__notice-text">
                  Номер счета — это все, что находится после слов «Счет на оплату». В нашем случае это: «№ 0100696 от 22 июля 2019 г.
                </p>
              </div>
            </section>
          </article>

          <article class="payment-method">
            <h3 class="payment-method__title">Наличными</h3>
            <p class="payment-method__description">
              Оплатить заказ наличными можно при самостоятельном заборе товара с нашего склада.
            </p>

            <div class="payment-method__notice">
              <p class="payment-method__notice-text">
                <span class="payment-method__notice-highlight">Обратите внимание!</span> 
                Если вам нужны заказные позиции, которых нет в наличии на складах, потребуется предоплата в размере 50% от суммы заказа.
              </p>
            </div>

            <h4 class="payment-method__subtitle">Возможные способы доставки</h4>
            <ul class="payment-method__delivery-options">
              <li>Самовывоз из склада.</li>
            </ul>

            <section class="payment-method__subsection">
              <h4 class="payment-method__subtitle">Как оплатить наличными?</h4>
              <p class="payment-method__description">
                При оформлении заказа в Корзине на этапе «Доставка» выберите «Самовывоз»:
              </p>
              <p class="payment-method__description">
                После оформления заказа мы свяжемся с вами и сообщим, когда можно будет приехать за товаром. Заранее обсуждайте с менеджером наличие товара на складе.
              </p>
            </section>
          </article>

        </section>
      </section>
    </article>
  </div>
</section>
@endsection