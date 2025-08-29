<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useOrderSuccess } from "../../../composables/useOrderSuccess.ts";
import { getProductImageUrl } from "../../../utils/images.ts";
import type { Order } from "../../../domain/services/OrderDomainService.ts";
import { isZeroPrice } from "../../../utils/priceUtils.ts";

const props = defineProps<{
    order: Order
}>()

// Композабл для управления логикой страницы успешного заказа
const {
    getQuantityDeclination,
    formatPrice,
    addToWishlist,
    goToCatalog,
    initialize
} = useOrderSuccess(props.order)

// Проверяем, нужно ли показать кнопку обновления страницы
const needPageReload = ref(false)

// Функция для обновления страницы
const reloadPage = () => {
    localStorage.removeItem('needPageReload')
    window.location.reload()
}

// Функция для перехода в каталог
const continueShopping = () => {
    if (needPageReload.value) {
        localStorage.removeItem('needPageReload')
        window.location.href = '/'
    } else {
        goToCatalog()
    }
}

onMounted(async () => {
    await initialize()
    
    // Проверяем флаг необходимости обновления страницы
    needPageReload.value = localStorage.getItem('needPageReload') === 'true'
})
</script>

<template>
    <main class="order-success-page">
        <div class="order-success-page__container">
            <h1 class="order-success-page__title">Заказ {{ order.increment_id || 'N/A' }} оформлен</h1>
            
            <div class="order-success-page__content">
                <!-- Благодарственное сообщение -->
                <section class="order-success-page__section order-success-page__section_type_message" aria-labelledby="order-status">
                    <div class="order-success-page__message">
                        <h2 id="order-status" class="visually-hidden">Статус заказа</h2>
                        Спасибо за ваш заказ. Он принят в работу.<br>
                        Мы свяжемся с вами в ближайшее время для подтверждения заказа.
                    </div>
                </section>

                <!-- Список товаров в заказе -->
                <section class="order-success-page__section order-success-page__section_type_products" aria-labelledby="products-title">
                    <h2 id="products-title" class="order-success-page__section-title">У вас в заказе</h2>
                    <div class="order-success-page__products">
                        <article 
                            v-for="item in (order.order_items || [])" 
                            :key="item.id || Math.random()"
                            class="order-product"
                            :class="`order-product_id_${item.id || 'unknown'}`"
                        >
                            <div class="order-product__image">
                                <img 
                                    class="order-product__img"
                                    :src="getProductImageUrl(item.image)" 
                                    :alt="item.name"
                                    loading="lazy"
                                >
                            </div>
                            <div class="order-product__content">
                                <header class="order-product__header">
                                    <h3 class="order-product__name">{{ item.name || 'Товар' }}</h3>
                                    <div class="order-product__sku">Артикул: {{ item.sku || 'N/A' }}</div>
                                    <div class="order-product__status">
                                        <span class="order-product__status-text">
                                            <span v-if="isZeroPrice(item.price)">Под заказ: </span>
                                            <span v-else>В наличии: </span>
                                            {{ item.quantity || 0 }} 
                                            {{ getQuantityDeclination(item.quantity || 0) }}
                                        </span>
                                    </div>
                                </header>
                                
                                <div class="order-product__controls">
                                    <div class="order-product__actions">
                                        <button 
                                            type="button"
                                            class="order-button order-button_type_link order-button_action_wishlist" 
                                            @click="addToWishlist(item.id)"
                                            aria-label="Добавить в избранное"
                                        >
                                            В избранное
                                        </button>
                                    </div>
                                    <div class="order-product__quantity" :id="`finish-quantity-${item.id}`">
                                        <span class="order-product__quantity-value">{{ item.quantity || 0 }}</span> 
                                        <span class="order-product__quantity-unit">
                                            {{ getQuantityDeclination(item.quantity || 0) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="order-product__totals">
                                    <div class="order-product__price">
                                        <span v-if="isZeroPrice(item.price)">Под заказ</span>
                                        <span v-else>{{ formatPrice((item.price || 0) * (item.quantity || 0)) }}</span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Итоговая сумма -->
                <section class="order-success-page__section order-success-page__section_type_total" aria-labelledby="total-title">
                    <div class="order-success-page__total">
                        <span id="total-title" class="order-success-page__total-label">Итого</span> 
                        <div class="order-success-page__total-value">
                            <span v-if="isZeroPrice(order.total_amount)">Под заказ</span>
                            <span v-else>{{ formatPrice(order.total_amount) }}</span>
                        </div>
                    </div>
                    <div class="order-success-page__actions">
                        <button 
                            type="button" 
                            class="order-button order-button_type_primary order-button_size_large"
                            @click="goToCatalog"
                            aria-label="Перейти в каталог товаров"
                        >
                            В каталог
                        </button>
                    </div>
                </section>

                <!-- Информация о доставке -->
                <section class="order-success-page__section order-success-page__section_type_delivery" aria-labelledby="delivery-title">
                    <h2 id="delivery-title" class="order-success-page__section-title">Доставка</h2>
                    <div class="order-info-section">
                        <div class="order-info-section__row">
                            <div class="order-info-section__label">
                                <span>Условия доставки</span>
                            </div>
                            <div class="order-info-section__value">
                                <div class="order-info-section__text">
                                    {{ order.shipping_title || 'Не указано' }}
                                </div>
                            </div>
                        </div>
                        <div class="order-info-section__separator" role="separator"></div>
                        <div class="order-info-section__row">
                            <div class="order-info-section__label">
                                <span>Получатель</span>
                            </div>
                            <div class="order-info-section__value">
                                <div class="order-info-section__text">
                                    <div class="order-info-section__contact">{{ order.customer_name || 'Не указано' }}</div>
                                    <a v-if="order.customer_phone" class="order-info-section__link" :href="`tel:${order.customer_phone}`">{{ order.customer_phone }}</a>
                                    <a v-if="order.customer_email" class="order-info-section__link" :href="`mailto:${order.customer_email}`">{{ order.customer_email }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Информация об оплате -->
                <section class="order-success-page__section order-success-page__section_type_payment" aria-labelledby="payment-title">
                    <h2 id="payment-title" class="order-success-page__section-title">Оплата</h2>
                    <div class="order-info-section">
                        <div class="order-info-section__row">
                            <div class="order-info-section__label">
                                <span>Способ оплаты</span>
                            </div>
                            <div class="order-info-section__value">
                                <div class="order-info-section__text">
                                    {{ order.payment_title || 'Не указано' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Кнопки действий -->
                <section class="order-success-page__section order-success-page__section_type_actions">
                    <div class="order-success-page__actions">
                        <button 
                            v-if="needPageReload"
                            @click="reloadPage"
                            class="order-success-page__button order-success-page__button--primary"
                            type="button"
                        >
                            Обновить страницу
                        </button>
                        <button 
                            @click="continueShopping"
                            class="order-success-page__button order-success-page__button--secondary"
                            type="button"
                        >
                            Продолжить покупки
                        </button>
                    </div>
                    <div v-if="needPageReload" class="order-success-page__auth-notice">
                        <p>Вы успешно авторизованы! Обновите страницу, чтобы увидеть изменения.</p>
                    </div>
                </section>
            </div>
        </div>
    </main>
</template>

<style scoped>
.order-success-page__section_type_actions {
    margin-top: 40px;
    text-align: center;
}

.order-success-page__actions {
    display: flex;
    gap: 16px;
    justify-content: center;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.order-success-page__button {
    padding: 12px 24px;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    min-width: 180px;
}

.order-success-page__button--primary {
    background: #0095d8;
    color: white;
}

.order-success-page__button--primary:hover {
    background: #007ad6;
}

.order-success-page__button--secondary {
    background: #f8f9fa;
    color: #333;
    border: 1px solid #dee2e6;
}

.order-success-page__button--secondary:hover {
    background: #e9ecef;
}

.order-success-page__auth-notice {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 6px;
    padding: 12px 16px;
    color: #155724;
    font-size: 14px;
    max-width: 400px;
    margin: 0 auto;
}

.order-success-page__auth-notice p {
    margin: 0;
}

@media (max-width: 768px) {
    .order-success-page__actions {
        flex-direction: column;
        align-items: center;
    }
    
    .order-success-page__button {
        width: 100%;
        max-width: 280px;
    }
}
</style>

