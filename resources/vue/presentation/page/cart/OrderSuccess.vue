<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useCartStore } from "../../../stores/cartStore.ts";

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
                                    :src="item.image || '/images/default-product.jpg'" 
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

<style scoped>
/* ===== ORDER SUCCESS BLOCK ===== */
.order-success {
    padding: 20px 0;
    background: #fff;
}

.order-success__container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}

.order-success__title {
    font-size: 2.5rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 30px;
    text-align: center;
}

.order-success__content {
    display: flex;
    flex-direction: column;
    gap: 40px;
}

.order-success__section {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.order-success__section_type_message .order-success__message {
    font-size: 1.6rem;
    line-height: 1.6;
    color: #495057;
    text-align: center;
    padding: 20px;
}

.order-success__section-title {
    font-size: 2rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #007bff;
}

.order-success__total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1.8rem;
    font-weight: 700;
}

.order-success__total-label {
    color: #2c3e50;
}

.order-success__total-value {
    color: #28a745;
    font-size: 2.2rem;
}

.order-success__actions {
    margin-top: 20px;
    text-align: right;
}

/* ===== PRODUCTS SECTION ===== */
.order-success__products {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* ===== PRODUCT BLOCK ===== */
.product {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    transition: box-shadow 0.2s ease;
}

.product:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.product__image {
    flex-shrink: 0;
    width: 120px;
    height: 120px;
    border-radius: 8px;
    overflow: hidden;
    background: #f8f9fa;
}

.product__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product__content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.product__header {
    flex: 1;
}

.product__name {
    font-size: 1.6rem;
    font-weight: 600;
    color: #2c3e50;
    line-height: 1.4;
    margin-bottom: 8px;
}

.product__sku {
    font-size: 1.3rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.product__status {
    font-size: 1.2rem;
    color: #28a745;
}

.product__status-text {
    font-weight: 500;
}

.product__controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.product__quantity {
    font-size: 1.4rem;
    color: #495057;
}

.product__quantity-value {
    font-weight: 600;
}

.product__quantity-unit {
    color: #6c757d;
}

.product__totals {
    text-align: right;
}

.product__price {
    font-size: 1.8rem;
    font-weight: 700;
    color: #28a745;
}

/* ===== INFO SECTION BLOCK ===== */
.info-section {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.info-section__row {
    display: flex;
    align-items: flex-start;
    gap: 20px;
}

.info-section__label {
    flex: 0 0 200px;
    font-size: 1.4rem;
    color: #495057;
    font-weight: 500;
}

.info-section__value {
    flex: 1;
}

.info-section__text {
    font-size: 1.4rem;
    color: #2c3e50;
    font-weight: 600;
    line-height: 1.5;
}

.info-section__contact {
    margin-bottom: 4px;
}

.info-section__link {
    color: #007bff;
    text-decoration: none;
    display: block;
    margin-bottom: 4px;
}

.info-section__link:hover {
    text-decoration: underline;
    color: #0056b3;
}

.info-section__separator {
    height: 1px;
    background: #dee2e6;
    margin: 15px 0;
}

/* ===== BUTTON BLOCK ===== */
.button {
    padding: 12px 24px;
    font-size: 1.4rem;
    font-weight: 600;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    background: none;
    text-decoration: none;
    display: inline-block;
}

.button_type_primary {
    background: #fd7e14;
    color: #fff;
}

.button_type_primary:hover {
    background: #e8681a;
    transform: translateY(-1px);
}

.button_type_link {
    color: #007bff;
    padding: 0;
    font-size: 1.3rem;
}

.button_type_link:hover {
    color: #0056b3;
    text-decoration: underline;
}

.button_size_large {
    padding: 15px 30px;
    font-size: 1.6rem;
}

/* ===== ACCESSIBILITY ===== */
.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 768px) {
    .order-success__title {
        font-size: 2rem;
    }
    
    .product {
        flex-direction: column;
        text-align: center;
    }
    
    .product__image {
        width: 100px;
        height: 100px;
        margin: 0 auto;
    }
    
    .product__controls {
        flex-direction: column;
        gap: 10px;
    }
    
    .info-section__row {
        flex-direction: column;
        gap: 10px;
    }
    
    .info-section__label {
        flex: none;
    }
    
    .order-success__total {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
    
    .order-success__actions {
        text-align: center;
    }
}
</style>
