<footer class="site-footer">
    <div class="container">
        <div class="site-footer__container">
            <div class="site-footer__contacts">
                <section class="site-footer__info">
                    <div class="site-footer__info-item">
                        <h2 class="site-footer__title">Мы на связи</h2>
                        <address class="site-footer__address">
                            <a href="mailto:info@industriation.ru" class="site-footer__email">info@industriation.ru</a>
                            <span class="site-footer__note">Для заявок и обратной связи</span>
                            <a href="tel:88005507252" class="site-footer__phone">8 800 550-72-52</a>
                            <span class="site-footer__note">Звонок бесплатный</span>
                            <button class="site-footer__callback-btn form-popup" type="button">Оставить заявку</button>
                        </address>
                    </div>
                </section>
            </div>
            
            <div class="site-footer__nav">
                <nav class="site-footer__nav-info" aria-label="Информация и ссылки">
                    <ul class="site-footer__nav-list">
                        <li class="site-footer__nav-group-1">
                            <h3 class="site-footer__nav-title">Информация для заказа</h3>
                            <ul class="site-footer__links">
                                <li><a href="{{ route('order') }}" class="site-footer__link">Оформление заказа</a></li>
                                <li><a href="{{ route('payment') }}" class="site-footer__link">Информация об оплате</a></li>
                                <li><a href="{{ route('delivery') }}" class="site-footer__link">Доставка</a></li>
                                <li><a href="{{ route('for-ul') }}" class="site-footer__link">Для юридических лиц</a></li>
                                <li><a href="{{ route('refund') }}" class="site-footer__link">Возврат товаров</a></li>
                                <li><a href="{{ route('personal') }}" class="site-footer__link">Защита личных данных</a></li>
                                <li><a href="{{ route('privacy') }}" class="site-footer__link">Политика конфиденциальности</a></li>
                            </ul>
                        </li>
                        <li class="site-footer__nav-group-2">
                            <h3 class="site-footer__nav-title">Компания</h3>
                            <ul class="site-footer__links">
                                <li><a href="{{ route('about') }}" class="site-footer__link">О компании</a></li>
                                <li><a href="{{ route('contacts') }}" class="site-footer__link">Адреса и телефоны</a></li>
                                <li><a href="#" class="site-footer__link">Сертификаты</a></li>
                                <li><a href="#" class="site-footer__link">Реквизиты</a></li>
                                <li><a href="https://industriation.ru/news/" class="site-footer__link">Новости</a></li>
                                <li><a href="https://industriation.ru/articles/" class="site-footer__link">Статьи</a></li>
                            </ul>
                        </li>
                        <li class="site-footer__nav-group-3">
                            <h3 class="site-footer__nav-title">Документация</h3>
                            <ul class="site-footer__links">
                                <li><a href="#" class="site-footer__link">Каталоги продукции</a></li>
                                <li><a href="#" class="site-footer__link">Техническая документация</a></li>
                                <li><a href="#" class="site-footer__link">Брошюры и буклеты</a></li>
                                <li><a href="#" class="site-footer__link">Опросные листы</a></li>
                                <li><a href="#" class="site-footer__link">Декларации</a></li>
                            </ul>
                        </li>
                    </ul>
                </nav>
            </div>
           
        </div>

        <hr class="site-footer__hr">

        <div class="site-footer__bottom">
            <div class="site-footer__copyright">
                &copy; 2014–{{ date('Y') }} Промышленная Автоматизация
                <p class="site-footer__rights">Все права защищены.</p>
            </div>
            <div class="site-footer__disclaimer">
                Информация на сайте WWW.INDUSTRIATION.RU не является публичной офертой.
                <br>
                <a rel="nofollow" href="#" class="site-footer__privacy-link">Политика конфиденциальности</a>
            </div>
            <div class="site-footer__social">
                <img src="{{ asset('assets/icons/vk.svg') }}" alt="ВКонтакте" class="site-footer__social-icon">
                <img src="{{ asset('assets/icons/youtube.svg') }}" alt="YouTube" class="site-footer__social-icon">
            </div>
        </div>
    </div>
</footer>
