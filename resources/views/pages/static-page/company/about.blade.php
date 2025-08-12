@extends('layouts.app')

@section('title', 'О компании')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'О компании', 'url' => null]
];

$navigation = [
    ['id' => 'about', 'title' => 'О компании', 'href' => '#about'],
    ['id' => 'contacts', 'title' => 'Адреса и телефоны', 'href' => '#contacts'],
    ['id' => 'requisites', 'title' => 'Реквизиты', 'href' => '#requisites'],
    ['id' => 'certificates', 'title' => 'Сертификаты', 'href' => '#certificates'],
    ['id' => 'news', 'title' => 'Новости', 'href' => '#news'],
    ['id' => 'articles', 'title' => 'Статьи', 'href' => '#articles']
];

// Определяем активный элемент (по умолчанию "О компании")
$activeItemId = 'about';
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="about-page">
  <header class="about-page__header">
    <h1 class="about-page__title">О компании</h1>
  </header>
  
  <div class="about-page__content">
    <!-- Навигация -->
    <aside class="about-page__navigation">
      <x-navigation.about-navigation :navigation="$navigation" :current-url="request()->url()" :active-item-id="$activeItemId" />
    </aside>
    
    <!-- Основной контент -->
    <article class="about-page__main-content">
      <section id="about" class="about-page__description">
        <p class="about-page__paragraph">
          «Промышленная Автоматизация» — интернет-магазин промышленного оборудования, который сочетает в себе огромный ассортимент, удобную структуру поиска и более 10 лет работы для обеспечения автоматизации технологических процессов.
        </p>
        
        <p class="about-page__paragraph">
          Для нас важны время, доверие и комфорт наших клиентов, именно поэтому система выстроена таким образом, чтобы коммуникация осуществлялась с одним сотрудником, который имеет технические знания и может закрыть все вопросы, возникающие в процессе сотрудничества.
        </p>
        
        <p class="about-page__paragraph">
          Помогаем заводам и предприятиям решать вопросы поставки комплектующих и запасных частей, создания и модернизации технических решений для обеспечения производственного процесса.
        </p>
        
        <p class="about-page__paragraph">
          В нашем каталоге Вы сможете найти более 450 тысяч товаров:
        </p>
        
        <ul class="about-page__product-list">
          <li class="about-page__product-item">Пневматическое оборудование Festo, Camozzi, SMC, E.MC, AirTAC, Pneumax.</li>
          <li class="about-page__product-item">Запорная и регулирующая арматура Genebre, Zetkama, Danfoss, Rushwork.</li>
          <li class="about-page__product-item">Контрольно-измерительное оборудование Siemens, Omron.</li>
          <li class="about-page__product-item">Подшипники SKF, ISB, NSK, TECHNIX, FAG.</li>
          <li class="about-page__product-item">Общие детали и узлы машин Sati, Fluro, PIZZIRANI, Chiaravalli.</li>
          <li class="about-page__product-item">Гидравлическое оборудование Bosch Rexroth, DIXON, DUPLOMATIC MS S.p.a.</li>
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