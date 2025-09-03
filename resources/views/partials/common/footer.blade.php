<!-- Schema.org разметка для организации -->
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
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
  "description": "{{ config('organization.description') }}",
  "foundingDate": "2014",
  "email": "{{ config('organization.contacts.email.general') }}",
  "telephone": "{{ config('organization.contacts.phones.main.number') }}",
  "address": {
    "@@type": "PostalAddress",
    "streetAddress": "{{ config('organization.address.street') }}",
    "addressLocality": "{{ config('organization.address.locality') }}",
    "addressRegion": "{{ config('organization.address.region') }}",
    "postalCode": "{{ config('organization.address.postal_code') }}",
    "addressCountry": "{{ config('organization.address.country') }}"
  },
  "contactPoint": [
    {
      "@@type": "ContactPoint",
      "telephone": "{{ config('organization.contacts.phones.main.number') }}",
      "contactType": "customer service",
      "areaServed": "RU",
      "availableLanguage": ["Russian"],
      "hoursAvailable": {
        "@@type": "OpeningHoursSpecification",
        "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
        "opens": "{{ config('organization.working_hours.structured.monday.open') }}",
        "closes": "{{ config('organization.working_hours.structured.monday.close') }}"
      }
    }
  ],
  "sameAs": [
    "{{ config('organization.social.vk') }}",
    "{{ config('organization.social.youtube') }}"
  ],
  "award": "Сертифицированный дистрибьютор AIGNEP, Camozi, GOETZE",
  "knowsAbout": [
    "Промышленная автоматизация",
    "Пневматическое оборудование", 
    "Фитинги",
    "Пневмоцилиндры",
    "Распределители"
  ],
  "hasCredential": {
    "@@type": "EducationalOccupationalCredential",
    "credentialCategory": "Сертификат качества",
    "recognizedBy": {
      "@@type": "Organization",
      "name": "ISO"
    }
  }
}
</script>

<div class="site-footer" itemscope itemtype="https://schema.org/WPFooter">
    <div class="container">
        <div class="site-footer__container">
            <div class="site-footer__contacts">
                <section class="site-footer__info" itemscope itemtype="https://schema.org/Organization">
                    <div class="site-footer__info-item">
                        <h2 class="site-footer__title">Мы на связи</h2>
                        <address class="site-footer__address" itemprop="address" itemscope itemtype="https://schema.org/PostalAddress">
                            <a href="mailto:{{ config('organization.contacts.email.general') }}" class="site-footer__email" itemprop="email">{{ config('organization.contacts.email.general') }}</a>
                            <span class="site-footer__note">Для заявок и обратной связи</span>
                            <a href="tel:{{ str_replace([' ', '(', ')', '-'], '', config('organization.contacts.phones.main.number')) }}" class="site-footer__phone" itemprop="telephone">{{ config('organization.contacts.phones.main.number') }}</a>
                            <span class="site-footer__note">Звонок бесплатный</span>
                            <button class="site-footer__callback-btn form-popup" type="button">Оставить заявку</button>
                        </address>
                    </div>
                </section>
            </div>
            
            <div class="site-footer__nav">
                <nav class="site-footer__nav-info" aria-label="Информация и ссылки" itemscope itemtype="https://schema.org/SiteNavigationElement">
                    <ul class="site-footer__nav-list" itemprop="about" itemscope itemtype="https://schema.org/ItemList">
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
                                <li><a href="{{ route('sertificates') }}" class="site-footer__link">Сертификаты</a></li>
                                <li><a href="{{ route('rekvizity') }}" class="site-footer__link">Реквизиты</a></li>
                            </ul>
                        </li>
                        <li class="site-footer__nav-group-3">
                            <h3 class="site-footer__nav-title">Документация</h3>
                            <ul class="site-footer__links">
                                <li><a href="{{ route('documentation.products') }}" class="site-footer__link">Каталоги продукции</a></li>
                                <li><a href="{{ route('documentation.technical') }}" class="site-footer__link">Техническая документация</a></li>
                                <li><a href="{{ route('documentation.booklets') }}" class="site-footer__link">Брошюры и буклеты</a></li>
                                <li><a href="{{ route('documentation.questionnaire') }}" class="site-footer__link">Опросные листы</a></li>
                                <li><a href="{{ route('documentation.declarations') }}" class="site-footer__link">Декларации</a></li>
                            </ul>
                        </li>
                    </ul>
                </nav>
            </div>
           
        </div>

        <hr class="site-footer__hr">

        <div class="site-footer__bottom">
            <div class="site-footer__copyright">
                &copy; 2014–{{ date('Y') }} {{ config('organization.name') }}
                <p class="site-footer__rights">Все права защищены.</p>
            </div>
            <div class="site-footer__disclaimer">
                Информация на сайте WWW.INDUSTRIATION.RU не является публичной офертой.
                <br>
                <a rel="nofollow" href="#" class="site-footer__privacy-link">Политика конфиденциальности</a>
            </div>
            <div class="site-footer__social" itemscope itemtype="https://schema.org/Organization">
                <meta itemprop="name" content="{{ config('organization.name') }}">
                <a href="{{ config('organization.social.vk') }}" itemprop="sameAs" target="_blank" rel="noopener" aria-label="ВКонтакте">
                    <img src="{{ asset('assets/icons/social/vk.svg') }}" alt="ВКонтакте" class="site-footer__social-icon">
                </a>
                <a href="{{ config('organization.social.youtube') }}" itemprop="sameAs" target="_blank" rel="noopener" aria-label="YouTube">
                    <img src="{{ asset('assets/icons/social/youtube.svg') }}" alt="YouTube" class="site-footer__social-icon">
                </a>
            </div>
        </div>
    </div>
</div>
