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

<div class="header" itemscope itemtype="https://schema.org/WPHeader">
  <!-- Верхняя панель с навигацией и контактами -->
  <div class="header__top-panel">
    <div class="container">
      <div class="header__top-content">
        <!-- Навигационное меню -->
        <nav class="header__top-menu" aria-label="Основная навигация">
          <a href="{{ route('contacts') }}" class="header__top-menu-link">Контакты и адреса</a>
          <a href="{{ route('delivery') }}" class="header__top-menu-link">Доставка и оплата</a>
          <a href="{{ route('about') }}" class="header__top-menu-link">О компании</a>
        </nav>
        
        <!-- Блок контактов -->
        <div class="header__contacts">
          <div class="header__contact-item">
            <div class="header__contact-main">8 800 550-72-52</div>
            <div class="header__contact-desc">Звонок бесплатный</div>
          </div>
          <div class="header__contact-item">
            <div class="header__contact-main">info@industriation.ru</div>
            <div class="header__contact-desc">Для заявок и обратной связи</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Placeholder для sticky header -->
  <div class="header__sticky-placeholder" id="sticky-placeholder"></div>
  
  <!-- Основная панель -->
  <div class="header__main-panel" id="sticky-header">
    <div class="container">
      <div class="header__content">
            <a class="header__logo" href="{{ route('home') }}">
                <img src="{{ asset('assets/icons/logo/main_logo.svg') }}"
                     alt="Интернет-магазин Промышленная Автоматизация" class="header__logo-img">
            </a>
            <div class="header__search-section">
                <button class="header__catalog-btn" id="external-catalog-btn" aria-label="Открыть каталог товаров">
                    <img src="{{ asset('assets/icons/catalog/catalog_menu.svg') }}" alt="Каталог" class="header__catalog-icon">
                    Каталог
                </button>
                <section class="header__search" aria-label="Поиск по сайту" itemscope itemtype="https://schema.org/WebSite">
                    <meta itemprop="url" content="{{ config('app.url') }}">
                    <meta itemprop="target" content="{{ config('app.url') }}/search?q={search_term_string}">

                    {{-- Vue компонент быстрого поиска --}}
                    <div data-vue-quick-search class="header__search-vue"></div>

                    {{-- Fallback форма для случаев без JS --}}
                    <noscript>
                        <form class="header__search-form" role="search" action="{{ route('search.index') }}" method="GET"
                              itemprop="potentialAction" itemscope itemtype="https://schema.org/SearchAction">
                            <input class="header__search-input" type="search" name="q" value="{{ request('q') }}"
                                   placeholder="Введите название товара или артикул"
                                   autocomplete="off" aria-label="Поиск товаров"
                                   itemprop="query-input" required>
                            <button class="header__search-btn" type="submit" aria-label="Выполнить поиск">
                                <img src="{{ asset('assets/icons/ui/search.svg') }}" alt="Поиск" class="header__search-icon">
                            </button>
                        </form>
                    </noscript>
                </section>
            </div>
            <nav class="header__user-actions" aria-label="Пользовательские действия" itemscope itemtype="https://schema.org/SiteNavigationElement">
                <div class="header__action" itemprop="name">
                    <a href="{{ route('wishlist') }}" id="favorite-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/wishlist/favorite.svg') }}" alt="Избранное" class="header__action-icon">
                        <div class="header__action-text">Избранное</div>
                        <div id="wishlist-counter-container"></div>
                    </a>
                    <div id="wishlist-dropdown-container" class="header__action-dropdown"></div>
                </div>

                <div class="header__action" itemprop="name">
                    <a href="{{ route('compare') }}" id="compare-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/compare/compare-blue.svg') }}" alt="Сравнение" class="header__action-icon">
                        <div class="header__action-text">Сравнение</div>
                        <div id="compare-counter-container"></div>
                    </a>
                    <div id="compare-dropdown-container" class="header__action-dropdown"></div>
                </div>

                <div class="header__action" itemprop="name">
                    <a href="{{ route('cart') }}" id="cart-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/cart/cart.svg') }}" alt="Корзина" class="header__action-icon">
                        <div class="header__action-text">Корзина</div>
                        <div id="cart-counter-container"></div>
                    </a>
                    <div id="cart-dropdown-container" class="header__action-dropdown"></div>
                </div>

                <div class="header__action" itemprop="name">
                    @auth
                        <!-- Авторизованный пользователь -->
                        <a href="#" id="profile-item" class="header__action-link" itemprop="url">
                            <img src="{{ asset('assets/icons/user/profile.svg') }}" alt="Профиль" class="header__action-icon">
                            <div class="header__action-text">Профиль</div>
                        </a>
                        <!-- Выпадающее меню для авторизованного пользователя -->
                        <div id="user-dropdown" class="header__action-dropdown user-dropdown">
                            <div class="user-dropdown__content">
                                <div class="user-dropdown__user-info">
                                    <div class="user-dropdown__avatar">
                                        <img src="{{ asset('assets/icons/user/profile.svg') }}" alt="Профиль">
                                    </div>
                                    <div class="user-dropdown__details">
                                        <div class="user-dropdown__phone">{{ auth()->user()->phone ?? '+7 (xxx) xxx-xx-xx' }}</div>
                                    </div>
                                </div>
                                <div class="user-dropdown__actions">
                                    <a href="#" class="user-dropdown__action">
                                        <img src="{{ asset('assets/icons/user/profile.svg') }}" alt="Профиль">
                                        Мой профиль
                                    </a>
                                    <a href="#" class="user-dropdown__action">
                                        <img src="{{ asset('assets/icons/cart/cart.svg') }}" alt="Заказы">
                                        Мои заказы
                                    </a>
                                                                <a href="{{ route('logout') }}" class="user-dropdown__action user-dropdown__logout">
                                <img src="{{ asset('assets/icons/user/login.svg') }}" alt="Выйти">
                                Выйти
                            </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Неавторизованный пользователь -->
                        <a href="#" id="login-item" class="header__action-link" itemprop="url">
                            <img src="{{ asset('assets/icons/user/login.svg') }}" alt="Войти" class="header__action-icon">
                            <div class="header__action-text">Войти</div>
                        </a>
                    @endauth
                </div>
              </nav>
          </div>
      </div>
  </div>
</div>

<!-- Сайдбар каталога -->
<div id="sidebar-catalog-app"></div>
