@extends('layouts.app')

@section('title', 'Оформление заказа')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Оформление заказа', 'url' => null]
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

// Определяем активный элемент (для оформления заказа)
$activeItemId = 'order';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="order-page">
  <header class="order-page__header">
    <h1 class="order-page__title">Оформление заказа</h1>
  </header>

  <div class="order-page__content">
    <!-- Навигация -->
    <aside class="order-page__navigation">
      <x-navigation.navigation-static :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>

    <!-- Основной контент -->
    <article class="order-page__main-content">
      <section class="order-content">
        <section class="order-content__section">
          
          <article class="order-step">
            <h2 class="order-step__title">1. Войти или зарегистрироваться</h2>
            <p class="order-step__description">
              Оформить заказ можно только в личном кабинете. Войдите или зарегистрируйтесь по номеру телефона:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-1.jpg" 
                alt="Вход в личный кабинет" 
                class="order-step__img">
            </figure>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">2. Добавить товар в "Корзину"</h2>
            <p class="order-step__description">
              В карточке товара выберите подходящие характеристики и нажмите "Добавить в корзину":
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-2.jpg" 
                alt="Добавление товара в корзину" 
                class="order-step__img">
            </figure>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">3. Перейти в корзину</h2>
            <p class="order-step__description">
              Для продолжения оформления заказа перейдите в "Корзину".
            </p>
            <p class="order-step__description">
              По клику на кнопку "Перейти в корзину" в карточке товара:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-3.jpg" 
                alt="Переход в корзину из карточки товара" 
                class="order-step__img">
            </figure>
            <p class="order-step__description">
              Или нажав на корзину в правом верхнем углу сайта:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-3.1.jpg" 
                alt="Корзина в правом верхнем углу" 
                class="order-step__img">
            </figure>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">4. Проверить заказ</h2>
            <p class="order-step__description">
              Проверьте состав заказа. Измените количество, отложите или удалите товар, если ошиблись с выбором:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-4.jpg" 
                alt="Проверка состава заказа" 
                class="order-step__img">
            </figure>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">5. Выберите способ доставки и укажите город доставки</h2>
            <p class="order-step__description">
              Выберите способ доставки.
            </p>
            
            <section class="order-step__subsection">
              <h3 class="order-step__subtitle">5.1 Самовывоз</h3>
              <figure class="order-step__image">
                <img 
                  src="assets/images/order/order-5.jpg" 
                  alt="Выбор самовывоза" 
                  class="order-step__img">
              </figure>
            </section>

            <section class="order-step__subsection">
              <h3 class="order-step__subtitle">5.2 Доставка транспортной компанией</h3>
              <p class="order-step__description">
                Выберите город доставки:
              </p>
              <figure class="order-step__image">
                <img 
                  src="assets/images/order/order-5.1.jpg" 
                  alt="Выбор города доставки" 
                  class="order-step__img">
              </figure>
              <p class="order-step__description">
                Мы перезвоним вам для подтверждения заказа. Если каких-то данных будет недоставать - уточним у вас.
              </p>
              <p class="order-step__description">
                После отправки заказа мы вышлем вам трек-номер, по которому вы сможете отследить статус доставки груза.
              </p>
            </section>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">6. Выбрать способ оплаты</h2>
            <p class="order-step__description">
              Выберите способ оплаты из предложенных:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-6.jpg" 
                alt="Выбор способа оплаты" 
                class="order-step__img">
            </figure>
          </article>

          <article class="order-step">
            <h2 class="order-step__title">7. Завершить оформление заказа</h2>
            <p class="order-step__description">
              Укажите ваши данные и нажмите кнопку "Оформить заказ". После поступления оплаты заказ будет оформлен:
            </p>
            <figure class="order-step__image">
              <img 
                src="assets/images/order/order-7.jpg" 
                alt="Завершение оформления заказа" 
                class="order-step__img">
            </figure>
          </article>

        </section>
      </section>
    </article>
  </div>
</section>
@endsection