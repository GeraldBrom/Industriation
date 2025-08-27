<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useCartStore } from "../../../stores/cartStore.ts";
import { getProductImageUrl } from "../../../utils/images.ts";

interface OrderItem {
    id: number
    name: string
    sku: string
    price: number
    quantity: number
    image?: string
}

interface Order {
    increment_id: string
    customer_name: string
    customer_phone: string
    customer_email: string
    total_amount: number
    shipping_title: string
    payment_title: string
    order_items: OrderItem[]
}

const props = defineProps<{
    order: Order
}>()

// Cart store
const cartStore = useCartStore();

/**
 * Склоняет слово "штука" в зависимости от количества
 */
function getQuantityDeclination(count: number): string {
    const lastDigit = count % 10
    const lastTwoDigits = count % 100
    
    if (lastTwoDigits >= 11 && lastTwoDigits <= 14) {
        return "штук"
    }
    
    switch (lastDigit) {
        case 1:
            return "штука"
        case 2:
        case 3:
        case 4:
            return "штуки"
        default:
            return "штук"
    }
}

/**
 * Форматирует цену с разделителями тысяч
 */
function formatPrice(price: number): string {
    return price.toLocaleString('ru-RU') + ' ₽'
}

/**
 * Добавляет товар в избранное
 */
function addToWishlist(productId: number) {
    if (typeof (window as any).wishlist !== 'undefined' && (window as any).wishlist.add) {
        (window as any).wishlist.add(productId);
    }
}

/**
 * Переход в каталог
 */
function goToCatalog() {
    window.location.href = '/catalog/';
}

/**
 * Очистка корзины после успешного заказа
 */
async function clearCart() {
    try {
        await cartStore.clearCart()
    } catch (error) {
        console.error('Ошибка при очистке корзины:', error)
    }
}

onMounted(async () => {
    // Очищаем корзину при успешном заказе
    await clearCart()
    
    // Аналитика
    if (typeof (window as any).gaAction === 'function') {
        (window as any).gaAction('click', 'order', 'checkout', props.order.total_amount)
    }
    if (typeof (window as any).ymAction === 'function') {
        (window as any).ymAction('final_zakaz')
    }
})
</script>

<template>
    <main class="order-success">
        <div class="order-success__container">
            <h1 class="order-success__title">Заказ {{ order.increment_id }} оформлен</h1>
            
            <div class="order-success__content">
                <!-- Благодарственное сообщение -->
                <section class="order-success__section order-success__section_type_message" aria-labelledby="order-status">
                    <div class="order-success__message">
                        <h2 id="order-status" class="visually-hidden">Статус заказа</h2>
                        Спасибо за ваш заказ. Он принят в работу.<br>
                        Мы свяжемся с вами в ближайшее время для подтверждения заказа.
                    </div>
                </section>

                <!-- Список товаров в заказе -->
                <section class="order-success__section order-success__section_type_products" aria-labelledby="products-title">
                    <h2 id="products-title" class="order-success__section-title">У вас в заказе</h2>
                    <div class="order-success__products">
                        <article 
                            v-for="item in order.order_items" 
                            :key="item.id"
                            class="product"
                            :class="`product_id_${item.id}`"
                        >
                            <div class="product__image">
                                <img 
                                    class="product__img"
                                    :src="getProductImageUrl(item.image)" 
                                    :alt="item.name"
                                    loading="lazy"
                                >
                            </div>
                            <div class="product__content">
                                <header class="product__header">
                                    <h3 class="product__name">{{ item.name }}</h3>
                                    <div class="product__sku">Артикул: {{ item.sku }}</div>
                                    <div class="product__status">
                                        <span class="product__status-text">
                                            Под заказ: {{ item.quantity }} 
                                            {{ getQuantityDeclination(item.quantity) }}
                                        </span>
                                    </div>
                                </header>
                                
                                <div class="product__controls">
                                    <div class="product__actions">
                                        <button 
                                            type="button"
                                            class="button button_type_link button_action_wishlist" 
                                            @click="addToWishlist(item.id)"
                                            aria-label="Добавить в избранное"
                                        >
                                            В избранное
                                        </button>
                                    </div>
                                    <div class="product__quantity" :id="`finish-quantity-${item.id}`">
                                        <span class="product__quantity-value">{{ item.quantity }}</span> 
                                        <span class="product__quantity-unit">
                                            {{ getQuantityDeclination(item.quantity) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="product__totals">
                                    <div class="product__price">{{ formatPrice(item.price * item.quantity) }}</div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Итоговая сумма -->
                <section class="order-success__section order-success__section_type_total" aria-labelledby="total-title">
                    <div class="order-success__total">
                        <span id="total-title" class="order-success__total-label">Итого</span> 
                        <div class="order-success__total-value">{{ formatPrice(order.total_amount) }}</div>
                    </div>
                    <div class="order-success__actions">
                        <button 
                            type="button" 
                            class="button button_type_primary button_size_large"
                            @click="goToCatalog"
                            aria-label="Перейти в каталог товаров"
                        >
                            В каталог
                        </button>
                    </div>
                </section>

                <!-- Информация о доставке -->
                <section class="order-success__section order-success__section_type_delivery" aria-labelledby="delivery-title">
                    <h2 id="delivery-title" class="order-success__section-title">Доставка</h2>
                    <div class="info-section">
                        <div class="info-section__row">
                            <div class="info-section__label">
                                <span>Условия доставки</span>
                            </div>
                            <div class="info-section__value">
                                <div class="info-section__text">
                                    {{ order.shipping_title }}
                                </div>
                            </div>
                        </div>
                        <div class="info-section__separator" role="separator"></div>
                        <div class="info-section__row">
                            <div class="info-section__label">
                                <span>Получатель</span>
                            </div>
                            <div class="info-section__value">
                                <div class="info-section__text">
                                    <div class="info-section__contact">{{ order.customer_name }}</div>
                                    <a class="info-section__link" :href="`tel:${order.customer_phone}`">{{ order.customer_phone }}</a>
                                    <a class="info-section__link" :href="`mailto:${order.customer_email}`">{{ order.customer_email }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Информация об оплате -->
                <section class="order-success__section order-success__section_type_payment" aria-labelledby="payment-title">
                    <h2 id="payment-title" class="order-success__section-title">Оплата</h2>
                    <div class="info-section">
                        <div class="info-section__row">
                            <div class="info-section__label">
                                <span>Способ оплаты</span>
                            </div>
                            <div class="info-section__value">
                                <div class="info-section__text">
                                    {{ order.payment_title }}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>
</template>


