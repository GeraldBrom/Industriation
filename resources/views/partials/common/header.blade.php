<header class="header">
  <div class="header__non-sticky">
    <div class="container">
        <nav class="header__top" aria-label="Верхнее меню">
            <ul class="header__top-list">
                <li><a href="{{ route('about') }}">О&nbsp;компании</a></li>
                <li><a href="{{ route('contacts') }}">Контакты и&nbsp;адреса</a></li>
                <li><a href="{{ route('delivery') }}">Доставка и&nbsp;оплата</a></li>
                <li><a href="{{ route('for-ul') }}">Для юридических лиц</a></li>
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
  </div>

  <div class="header__sticky-placeholder" id="sticky-placeholder"></div>
  
  <div class="header__sticky" id="sticky-header">
    <div class="container">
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
              <section class="header__search" aria-label="Поиск по сайту">
                  <form class="header__search-form" role="search" action="#" method="GET" onsubmit="return false;">
                      <input class="search-input" id="search_header_input" type="search" name="q" value="{{ request('q') }}"
                             placeholder="Введите название товара или артикул" 
                             autocomplete="off" aria-label="Поиск товаров" disabled>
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
                  <a href="#" id="favorite-item" class="header__wishlist-link">
                      <img src="{{ asset('assets/icons/favorite.svg') }}" alt="Избранное" class="icon-favorite">
                      <div class="name">Избранное</div>
                      <div class="wishlist-data"></div>
                  </a>
                  <div id="wishlist-dropdown-container"></div>
              </div>

              <div class="header__action header__action--desktop header__compare-container">
                  <a href="#" id="compare-item" class="header__compare-link">
                      <img src="{{ asset('assets/icons/compare.svg') }}" alt="Сравнения" class="icon-compare">
                      <div class="name">Сравнения</div>
                      <div class="compare-data"></div>
                  </a>
                  <div id="compare-dropdown-container"></div>
              </div>
              
              <div class="header__action header__action--desktop header__cart-container">
                  <a href="#" id="cart-item" class="header__cart header__cart-link">
                      <img src="{{ asset('assets/icons/cart.svg') }}" alt="Корзина" class="icon-cart">
                      <div class="name">Корзина</div>
                      <div class="header__cart-count">{{ session('cart.count', 0) }}</div>
                  </a>
                  <div id="cart-dropdown-container"></div>
              </div>
          </nav>
        </div>
    </div>
  </div>

  <div class="header__non-sticky-nav">
    <div class="container">
      <div class="header__navigation">
          <nav class="header__nav" aria-label="Главное меню">
              <ul class="header__nav-menu">
                          <li class="header__nav-menu-item" data-dropdown="fittings">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Фитинги</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <!-- Dropdown меню для фитингов -->
                              <div class="header__dropdown" id="dropdown-fittings" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href=" ">Прямые фитинги</a>
                                      <a href="#">Угловые фитинги</a>
                                      <a href="#">Тройники</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="tubes">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Трубки</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-tubes" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Полиуретановые</a>
                                      <a href="#">Нейлоновые</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="distributors">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Распределители</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-distributors" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href=" #">Ручные</a>
                                      <a href="#">Пневматические</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="cylinders">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Пневмоцилиндры</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-cylinders" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Компактные</a>
                                      <a href="#">Стандартные</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="air-preparation">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Подготовка воздуха</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-air-preparation" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Фильтры</a>
                                      <a href="#">Регуляторы</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="sensors">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Датчики и КИП</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-sensors" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Датчики давления</a>
                                      <a href="#">Датчики расхода</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="bearings">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Подшипники</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-bearings" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Шариковые</a>
                                      <a href="#">Роликовые</a>
                                  </div>
                              </div>
                          </li>
                          <li class="header__nav-menu-item" data-dropdown="hydraulic">
                              <div class="header__nav-menu-item-link">
                                  <a href="#">Гидравлическое оборудование</a>
                                  <i class="arrow-down"></i>
                              </div>
                              <div class="header__dropdown" id="dropdown-hydraulic" style="display: none;">
                                  <div class="dropdown-content">
                                      <a href="#">Насосы</a>
                                      <a href="#">Клапаны</a>
                                  </div>
                              </div>
                          </li>
              </ul>
          </nav>
      </div>
    </div>
  </div>

  <!-- Mobile Navigation -->
  <div class="mobile-navigation" style="display: none;">
    <div class="mobile-navigation__container">
      <div class="mobile-navigation__item">
        <button class="mobile-navigation__action" id="mobile-catalog-btn" aria-label="Каталог">
          <img src="{{ asset('assets/icons/catalog_menu.svg') }}" alt="Каталог" class="mobile-navigation__icon">
          <span class="mobile-navigation__label">Каталог</span>
        </button>
      </div>
      <div class="mobile-navigation__item">
        <button class="mobile-navigation__action" aria-label="Поиск" disabled>
          <img src="{{ asset('assets/icons/search.svg') }}" alt="Поиск" class="mobile-navigation__icon">
          <span class="mobile-navigation__label">Поиск</span>
        </button>
      </div>
      <div class="mobile-navigation__item">
        <a href="#" class="mobile-navigation__action" aria-label="Избранное">
          <img src="{{ asset('assets/icons/favorite.svg') }}" alt="Избранное" class="mobile-navigation__icon">
          <span class="mobile-navigation__label">Избранное</span>
          <div class="mobile-navigation__badge wishlist-data-mobile"></div>
        </a>
      </div>
      <div class="mobile-navigation__item">
        <a href="#" class="mobile-navigation__action" aria-label="Сравнение">
          <img src="{{ asset('assets/icons/compare.svg') }}" alt="Сравнение" class="mobile-navigation__icon">
          <span class="mobile-navigation__label">Сравнение</span>
          <div class="mobile-navigation__badge compare-data-mobile"></div>
        </a>
      </div>
      <div class="mobile-navigation__item">
        <a href="#" class="mobile-navigation__action" aria-label="Корзина">
          <img src="{{ asset('assets/icons/cart.svg') }}" alt="Корзина" class="mobile-navigation__icon">
          <span class="mobile-navigation__label">Корзина</span>
          <div class="mobile-navigation__badge mobile-cart-count">{{ session('cart.count', 0) }}</div>
        </a>
      </div>
    </div>
  </div>
</header>
