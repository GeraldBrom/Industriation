<!-- Секция заявки на консультацию -->
<section class="request" aria-labelledby="request-title">
    <div class="request__container">
        <div class="request__content">
            <h2 id="request-title" class="request__title">Не можете найти то, что вам нужно?</h2>
            <p id="request-text" class="request__text">
                Оставьте заявку и опишите, какое оборудование вам необходимо.<br>
                Мы свяжемся с вами и поможем подобрать оборудование.
            </p>
            <button 
                type="button" 
                class="request__button form-popup" 
                data-type="send_order" 
                aria-label="Оставить заявку на консультацию"
                aria-describedby="request-text">
                Оставить заявку
            </button>
        </div>
        <div class="request__image" role="img" aria-label="Иллюстрация консультации">
            <img src="{{ asset('assets/images/home-form.jpg') }}" alt="Иллюстрация консультации" />
        </div>
    </div>
</section>
