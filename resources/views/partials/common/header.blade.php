<!-- Schema.org разметка для навигации и поиска -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebSite",
  "name": "{{ config('organization.name') }}",
  "url": "{{ config('app.url') }}",
  "potentialAction": {
    "@@type": "SearchAction",
    "target": {
      "@@type": "EntryPoint",
      "urlTemplate": "{{ config('app.url') }}/search?q={search_term_string}"
    },
    "query-input": "required name=search_term_string"
  },
  "publisher": {
    "@@type": "Organization",
    "name": "{{ config('organization.name') }}",
    "legalName": "{{ config('organization.legal_name') }}",
    "url": "{{ config('app.url') }}",
    "logo": {
      "@@type": "ImageObject",
      "url": "{{ asset(config('organization.logo.url')) }}",
      "width": "{{ config('organization.logo.width') }}",
      "height": "{{ config('organization.logo.height') }}"
    },
    "address": {
      "@@type": "PostalAddress",
      "streetAddress": "{{ config('organization.address.street') }}",
      "addressLocality": "{{ config('organization.address.locality') }}",
      "addressRegion": "{{ config('organization.address.region') }}",
      "postalCode": "{{ config('organization.address.postal_code') }}",
      "addressCountry": "{{ config('organization.address.country') }}"
    },
    "contactPoint": {
      "@@type": "ContactPoint",
      "telephone": "{{ config('organization.contacts.phones.main.number') }}",
      "contactType": "customer service",
      "areaServed": "RU",
      "availableLanguage": "Russian"
    }
  }
}
</script>

<header class="header" itemscope itemtype="https://schema.org/WPHeader">
  <div class="header__non-sticky">
        <nav class="header__top" aria-label="Верхнее меню" itemscope itemtype="https://schema.org/SiteNavigationElement">
            <ul class="header__top-list">
                <li itemprop="name"><a href="{{ route('about') }}" itemprop="url">О&nbsp;компании</a></li>
                <li itemprop="name"><a href="{{ route('contacts') }}" itemprop="url">Контакты и&nbsp;адреса</a></li>
                <li itemprop="name"><a href="{{ route('delivery') }}" itemprop="url">Доставка и&nbsp;оплата</a></li>
                <li itemprop="name"><a href="{{ route('for-ul') }}" itemprop="url">Для юридических лиц</a></li>
            </ul>
            <div class="header__contacts-order">
                <div class="header__contacts">
                    <div class="header__phone">
                        <img src="{{ asset('assets/icons/small_phone.svg') }}" alt="Телефон" class="icon-address">
                        <a class="title" href="tel:88005507252">8&nbsp;800&nbsp;550-72-52</a>
                    </div>
                    <div class="header__mail copy-hover">
                        <img src="{{ asset('assets/icons/small_email.svg') }}" alt="Email" class="icon-address">
                        <a href="mailto:info@industriation.ru"
                        class="title text">info@industriation.ru</a>
                    </div>
                </div>
                <div class="header__question-icon">
                    <img src="{{ asset('assets/icons/small_question.svg') }}" alt="Вопрос" class="icon-address">
                </div>
                <button type="button" class="header__order-btn form-popup" data-type="send_order" aria-label="Оставить заявку">
                    Оставить заявку
                </button>
            </div>
        </nav>
  </div>

  <div class="header__sticky-placeholder" id="sticky-placeholder"></div>
  
  <div class="header__sticky" id="sticky-header">
        <div class="header__middle">
          <a class="header__logo-link" href="{{ route('home') }}">
              <img src="{{ asset('assets/icons/main_logo.svg') }}"
                   alt="Интернет-магазин Промышленная Автоматизация" class="header__logo">
          </a>
          <div class="header__catalog-search">
              <button class="catalog-menu__button" id="external-catalog-btn" aria-label="Открыть каталог товаров">
                  <img src="{{ asset('assets/icons/catalog_menu.svg') }}" alt="Каталог" class="icon-catalog">
                  Каталог
              </button>
              <section class="header__search" aria-label="Поиск по сайту" itemscope itemtype="https://schema.org/WebSite">
                  <meta itemprop="url" content="{{ config('app.url') }}">
                  <form class="header__search-form" role="search" action="#" method="GET" onsubmit="return false;" 
                        itemprop="potentialAction" itemscope itemtype="https://schema.org/SearchAction">
                      <meta itemprop="target" content="{{ config('app.url') }}/search?q={search_term_string}">
                      <input class="search-input" id="search_header_input" type="search" name="q" value="{{ request('q') }}"
                             placeholder="Введите название товара или артикул" 
                             autocomplete="off" aria-label="Поиск товаров" disabled
                             itemprop="query-input" required>
                      <button class="search-btn" type="submit" id="search-btn" aria-label="Выполнить поиск" disabled>
                          <img src="{{ asset('assets/icons/search.svg') }}" alt="Поиск" class="icon-search">
                      </button>
                  </form>
              </section>
          </div>
          <nav class="header__actions" aria-label="Пользовательские действия">
                <a href="#" id="login-item" class="header__action header__action--desktop">
                    <img src="{{ asset('assets/icons/login.svg') }}" alt="Войти" class="icon-user">
                    <div class="name">Войти</div>
                </a>

              <div class="header__action header__action--desktop header__wishlist-container">
                  <a href="{{ route('wishlist') }}" id="favorite-item" class="header__wishlist-link">
                      <img src="{{ asset('assets/icons/favorite.svg') }}" alt="Избранное" class="icon-favorite">
                      <div class="name">Избранное</div>
                      <div class="wishlist-data"></div>
                  </a>
                  <div id="wishlist-dropdown-container"></div>
              </div>

              <div class="header__action header__action--desktop header__compare-container">
                  <a href="{{ route('compare') }}" id="compare-item" class="header__compare-link">
                      <img src="{{ asset('assets/icons/compare.svg') }}" alt="Сравнения" class="icon-compare">
                      <div class="name">Сравнения</div>
                      <div class="compare-data"></div>
                  </a>
                  <div id="compare-dropdown-container"></div>
              </div>
              
              <div class="header__action header__action--desktop header__cart-container">
                  <a href="{{ route('cart') }}" id="cart-item" class="header__cart header__cart-link">
                      <img src="{{ asset('assets/icons/cart.svg') }}" alt="Корзина" class="icon-cart">
                      <div class="name">Корзина</div>
                      <div class="cart-data"></div>
                  </a>
                  <div id="cart-dropdown-container"></div>
              </div>
            </nav>
        </div>
  </div>

  <div class="header__non-sticky-nav">
    <div class="header__bottom">
      <div class="header__navigation">
          <nav class="header__nav" aria-label="Главное меню" itemscope itemtype="https://schema.org/SiteNavigationElement">
              <ul class="header__nav-menu" itemprop="about" itemscope itemtype="https://schema.org/ItemList">
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Фитинги', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9440-category-40x40.png', 'title' => 'Фитинги цанговые', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6374-category-40x40.png', 'title' => 'Угловые фитинги', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6393-category-40x40.png', 'title' => 'Фитинги с накидной гайкой', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6384-category-40x40.png', 'title' => 'Фитинги ниппельные', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/brand-category/new/6399-category-40x40.png', 'title' => 'Кольцевые детали', 'href' => '#']
                    ]
                ])
                @endcomponent

                @component('components.navigation.dropdown-header-navigation-two-columns', [
                    'title' => ['title' => 'Трубки', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9426-category-40x40.png', 'title' => 'Полиуретановые трубки', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9428-category-40x40.png', 'title' => 'Полиамидные трубки', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9431-category-40x40.png', 'title' => 'Тефлоновые трубки', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9427-category-40x40.png', 'title' => 'Полиэтиленовые трубки', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2520-category-40x40.png', 'title' => 'Трубки спиральные', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9430-category-40x40.png', 'title' => 'Полиэстеровые трубки', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Распределители', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1550-category-40x40.png', 'title' => 'Распределители с электро и пневмоуправлением', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1591-category-40x40.png', 'title' => 'Распределители с механическим и ручным управлением', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1650-category-40x40.png', 'title' => 'Пропорциональные распределители и регуляторы', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Пневмоцилиндры', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1136-category-40x40.png', 'title' => 'Штоковые пневмоцилиндры', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1178-category-40x40.png', 'title' => 'Бесштоковые пневмоцилиндры', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9446-category-40x40.png', 'title' => 'Поворотные приводы', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/1223-category-40x40.png', 'title' => 'Баллонные и диафрагменные приводы', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation-two-columns', [
                    'title' => ['title' => 'Подготовка воздуха', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2318-category-40x40.png', 'title' => 'Регуляторы давления', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2275-category-40x40.png', 'title' => 'Фильтры-регуляторы', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2284-category-40x40.png', 'title' => 'Фильтры пневматические', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2405-category-40x40.png', 'title' => 'Манометры и вакуумметры', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2260-category-40x40.png', 'title' => 'Комбинации блоков подготовки воздуха', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2304-category-40x40.png', 'title' => 'Фильтропатроны', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2342-category-40x40.png', 'title' => 'Маслораспылители', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2384-category-40x40.png', 'title' => 'Модули разветвления', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2396-category-40x40.png', 'title' => 'Отвод конденсата', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2404-category-40x40.png', 'title' => 'Усилители давления', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2377-category-40x40.png', 'title' => 'Осушители воздуха', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Датчики и КИП', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2073-category-40x40.png', 'title' => 'Датчики', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/5226-category-40x40.png', 'title' => 'Устройства контроля', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/brand-category/new/5222-category-40x40.png', 'title' => 'Электротехническое оборудование', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/5215-category-40x40.png', 'title' => 'Блоки питания', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2754-category-40x40.png', 'title' => 'Провода и кабели', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/5225-category-40x40.png', 'title' => 'Измерительные устройства', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/2807-category-40x40.png', 'title' => 'Разъемы', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Подшипники', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9440-category-40x40.png', 'title' => 'Фитинги цанговые', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6374-category-40x40.png', 'title' => 'Фитинги резьбовые пневматические', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6393-category-40x40.png', 'title' => 'Фитинги с накидной гайкой', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6384-category-40x40.png', 'title' => 'Фитинги ниппельные', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/brand-category/new/6399-category-40x40.png', 'title' => 'Кольцевые детали', 'href' => '#']
                    ]
                ])
                @endcomponent
                @component('components.navigation.dropdown-header-navigation', [
                    'title' => ['title' => 'Гидравлическое оборудование', 'href' => '#'],
                    'items' => [
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/9440-category-40x40.png', 'title' => 'Фитинги цанговые', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6374-category-40x40.png', 'title' => 'Фитинги резьбовые пневматические', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6393-category-40x40.png', 'title' => 'Фитинги с накидной гайкой', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/categories-png/6384-category-40x40.png', 'title' => 'Фитинги ниппельные', 'href' => '#'],
                        ['img' => 'https://industriation.ru/image/cache/catalog/brand-category/new/6399-category-40x40.png', 'title' => 'Кольцевые детали', 'href' => '#']
                    ]
                ])
                @endcomponent
              </ul>
          </nav>
      </div>
    </div>
  </div>
</header>
