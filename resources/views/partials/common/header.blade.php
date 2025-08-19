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
  <!-- Placeholder для sticky header -->
  <div class="header__sticky-placeholder" id="sticky-placeholder"></div>
  
  <!-- Основная панель -->
  <div class="header__main-panel" id="sticky-header">
    <div class="container">
      <div class="header__content">
            <a class="header__logo" href="{{ route('home') }}">
                <img src="{{ asset('assets/icons/main_logo.svg') }}"
                     alt="Интернет-магазин Промышленная Автоматизация" class="header__logo-img">
            </a>
            <div class="header__search-section">
                <button class="header__catalog-btn" id="external-catalog-btn" aria-label="Открыть каталог товаров">
                    <img src="{{ asset('assets/icons/catalog_menu.svg') }}" alt="Каталог" class="header__catalog-icon">
                    Каталог
                </button>
                <section class="header__search" aria-label="Поиск по сайту" itemscope itemtype="https://schema.org/WebSite">
                    <meta itemprop="url" content="{{ config('app.url') }}">
                    <form class="header__search-form" role="search" action="#" method="GET" onsubmit="return false;" 
                          itemprop="potentialAction" itemscope itemtype="https://schema.org/SearchAction">
                        <meta itemprop="target" content="{{ config('app.url') }}/search?q={search_term_string}">
                        <input class="header__search-input" id="search_header_input" type="search" name="q" value="{{ request('q') }}"
                               placeholder="Введите название товара или артикул" 
                               autocomplete="off" aria-label="Поиск товаров" disabled
                               itemprop="query-input" required>
                        <button class="header__search-btn" type="submit" id="search-btn" aria-label="Выполнить поиск" disabled>
                            <img src="{{ asset('assets/icons/search.svg') }}" alt="Поиск" class="header__search-icon">
                        </button>
                    </form>
                </section>
            </div>
            <nav class="header__user-actions" aria-label="Пользовательские действия" itemscope itemtype="https://schema.org/SiteNavigationElement">
                <div class="header__action header__action--wishlist header__action--desktop" itemprop="name">
                    <a href="{{ route('wishlist') }}" id="favorite-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/favorite.svg') }}" alt="Избранное" class="header__action-icon">
                        <div class="header__action-text">Избранное</div>
                        <div class="header__action-counter"></div>
                    </a>
                    <div id="wishlist-dropdown-container" class="header__action-dropdown"></div>
                </div>

                <div class="header__action header__action--cart header__action--desktop" itemprop="name">
                    <a href="{{ route('cart') }}" id="cart-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/cart.svg') }}" alt="Корзина" class="header__action-icon">
                        <div class="header__action-text">Корзина</div>
                        <div class="header__action-counter"></div>
                    </a>
                    <div id="cart-dropdown-container" class="header__action-dropdown"></div>
                </div>

                <div class="header__action header__action--login header__action--desktop" itemprop="name">
                    <a href="#" id="login-item" class="header__action-link" itemprop="url">
                        <img src="{{ asset('assets/icons/login.svg') }}" alt="Войти" class="header__action-icon">
                        <div class="header__action-text">Войти</div>
                    </a>
                </div>
              </nav>
          </div>
      </div>
  </div>
</header>

<!-- Сайдбар каталога -->
<div id="sidebar-catalog-app"></div>
