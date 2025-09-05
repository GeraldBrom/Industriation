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

// Дополнительные методы для нового дизайна
const formatOrderDate = (dateString: string) => {
    if (!dateString) return new Date().toLocaleDateString('ru-RU')
    return new Date(dateString).toLocaleDateString('ru-RU')
}

const showRelatedProducts = (productId: number) => {
    // Логика показа сопутствующих товаров
    console.log('Показать сопутствующие товары для продукта:', productId)
}

const downloadOrder = () => {
    // Логика скачивания заказа
    console.log('Скачать заказ')
}

const printOrder = () => {
    // Логика печати заказа
    window.print()
}

const repeatOrder = () => {
    // Логика повторения заказа
    console.log('Повторить заказ')
}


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
            <!-- Карточка заказа -->
            <div class="order-card">
                <!-- Заголовок заказа -->
                <div class="order-card__header">
                    <div class="order-card__info">
                        <h1 class="order-card__title">Заказ №{{ order.increment_id || 'N/A' }}</h1>
                        <div class="order-card__date">от {{ formatOrderDate(order.created_at) }}</div>
                    </div>
                    <div class="order-card__status">
                        <span class="order-status order-status--processing">В обработке</span>
                    </div>
                </div>


                <!-- Список товаров -->
                <div class="order-card__products">
                    <div 
                        v-for="item in (order.order_items || [])" 
                        :key="item.id || Math.random()"
                        class="product-item"
                    >
                        <div class="product-item__image">
                            <img 
                                class="product-item__img"
                                :src="getProductImageUrl(item.image)" 
                                :alt="item.name"
                                loading="lazy"
                            >
                        </div>
                        <div class="product-item__content">
                            <div class="product-item__info">
                                <h3 class="product-item__name">{{ item.name || 'Товар' }}</h3>
                                <div class="product-item__sku">Артикул: {{ item.sku || 'N/A' }}</div>
                                <button 
                                    type="button"
                                    class="product-item__related-btn"
                                    @click="showRelatedProducts(item.id)"
                                >
                                    Сопутствующие товары
                                    <svg class="product-item__arrow" width="16" height="16" viewBox="0 0 16 16" fill="none">
                                        <path d="M6 4L10 8L6 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="product-item__pricing">
                            <div class="product-item__price">
                                <span class="product-item__price-label">Цена:</span>
                                <span class="product-item__price-value">
                                    <span v-if="isZeroPrice(item.price)">Под заказ</span>
                                    <span v-else>{{ formatPrice(item.price) }}</span>
                                </span>
                            </div>
                            <div class="product-item__total">
                                {{ item.quantity || 0 }} шт. × 
                                <span v-if="isZeroPrice(item.price)">Под заказ</span>
                                <span v-else>{{ formatPrice(item.price) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Нижняя секция с действиями и итогом -->
                <div class="order-card__footer">
                    <div class="order-actions">
                        <button 
                            type="button"
                            class="order-actions__btn order-actions__btn--download"
                            @click="downloadOrder"
                        >
                            <svg class="order-actions__icon" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M12 16L7 11L8.4 9.6L11 12.2V4H13V12.2L15.6 9.6L17 11L12 16Z" fill="currentColor"/>
                                <path d="M5 20V18H19V20H5Z" fill="currentColor"/>
                            </svg>
                            Скачать
                        </button>
                        <button 
                            type="button"
                            class="order-actions__btn order-actions__btn--print"
                            @click="printOrder"
                        >
                            <svg class="order-actions__icon" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M18 7H6V3H18V7Z" fill="currentColor"/>
                                <path d="M18 21H6V15H18V21Z" fill="currentColor"/>
                                <path d="M22 11V15H20V11C20 9.9 19.1 9 18 9H6C4.9 9 4 9.9 4 11V15H2V11C2 8.8 3.8 7 6 7H18C20.2 7 22 8.8 22 11Z" fill="currentColor"/>
                            </svg>
                            Распечатать
                        </button>
                    </div>
                    <div class="order-summary">
                        <div class="order-summary__total">
                            <span class="order-summary__total-label">Итого:</span>
                            <span class="order-summary__total-value">
                                <span v-if="isZeroPrice(order.total_amount)">Под заказ</span>
                                <span v-else>{{ formatPrice(order.total_amount) }}</span>
                            </span>
                        </div>
                        <button 
                            type="button"
                            class="order-summary__repeat-btn"
                            @click="repeatOrder"
                        >
                            Повторить
                        </button>
                    </div>
                </div>
            </div>

            <!-- Дополнительные действия -->
            <div v-if="needPageReload || true" class="order-success-page__additional-actions">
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
        </div>
    </main>
</template>

<style scoped>
/* Основные стили страницы */
.order-success-page {
    padding: 20px;
    background-color: #f8f9fa;
    min-height: 100vh;
}

.order-success-page__container {
    max-width: 1440px;
    margin: 0 auto;
}

/* Карточка заказа */
.order-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    margin-bottom: 24px;
}

/* Заголовок заказа */
.order-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px;
    border-bottom: 1px solid #ebebeb;
}

.order-card__info {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.order-card__title {
    font-family: 'Roboto', sans-serif;
    font-weight: 600;
    font-size: 20px;
    line-height: 20px;
    color: #000;
    margin: 0;
    letter-spacing: 0.2px;
}

.order-card__date {
    font-family: 'Roboto', sans-serif;
    font-weight: 400;
    font-size: 16px;
    line-height: 20px;
    color: #000;
    letter-spacing: 0.16px;
}

.order-status {
    padding: 4px 8px;
    border-radius: 6px;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 16px;
    text-align: center;
}

.order-status--processing {
    background: #e0f3ff;
    color: #009afe;
}

/* Товары в заказе */
.order-card__products {
    background: white;
}

.product-item {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 8px 16px;
    border-bottom: 1px solid #efefef;
}

.product-item:last-child {
    border-bottom: none;
}

.product-item__image {
    flex-shrink: 0;
    width: 100px;
    height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}

.product-item__img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.product-item__content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.product-item__info {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.product-item__name {
    font-family: 'Roboto', sans-serif;
    font-weight: 400;
    font-size: 16px;
    line-height: 20px;
    color: #000;
    margin: 0;
    letter-spacing: 0.16px;
}

.product-item__sku {
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    font-size: 14px;
    color: #a7a7a7;
}

.product-item__related-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: #e0f3ff;
    border: none;
    border-radius: 8px;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 14px;
    color: #009afe;
    cursor: pointer;
    transition: background-color 0.2s ease;
    width: fit-content;
}

.product-item__related-btn:hover {
    background: #d1ecff;
}

.product-item__arrow {
    color: #009afe;
}

.product-item__pricing {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: flex-end;
    flex-shrink: 0;
}

.product-item__price {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 18px;
    color: #1b2128;
}

.product-item__price-label {
    font-family: 'Inter', sans-serif;
    font-weight: 400;
}

.product-item__price-value {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
}

.product-item__total {
    font-family: 'Inter', sans-serif;
    font-weight: 400;
    font-size: 18px;
    color: #1b2128;
}

/* Нижняя секция */
.order-card__footer {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    padding: 16px;
}

.order-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.order-actions__btn {
    display: flex;
    align-items: center;
    gap: 4px;
    background: none;
    border: none;
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    font-size: 14px;
    color: #595959;
    cursor: pointer;
    transition: color 0.2s ease;
}

.order-actions__btn:hover {
    color: #333;
}

.order-actions__icon {
    width: 24px;
    height: 24px;
    color: #595959;
}

.order-summary {
    display: flex;
    flex-direction: column;
    gap: 16px;
    align-items: flex-end;
}

.order-summary__total {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 20px;
    color: #1b2128;
}

.order-summary__total-label {
    font-family: 'Inter', sans-serif;
    font-weight: 400;
}

.order-summary__total-value {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
}

.order-summary__repeat-btn {
    padding: 16px 64px;
    background: #e0f3ff;
    border: none;
    border-radius: 8px;
    font-family: 'Inter', sans-serif;
    font-weight: 700;
    font-size: 16px;
    color: #009afe;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.order-summary__repeat-btn:hover {
    background: #d1ecff;
}

/* Дополнительные действия */
.order-success-page__additional-actions {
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

/* Адаптивность */
@media (max-width: 768px) {
    .order-success-page {
        padding: 16px;
    }
    
    .order-card__header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    
    .product-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    
    .product-item__image {
        width: 80px;
        height: 80px;
    }
    
    .product-item__pricing {
        align-items: flex-start;
        width: 100%;
    }
    
    .order-card__footer {
        flex-direction: column;
        gap: 20px;
        align-items: flex-start;
    }
    
    .order-summary {
        align-items: flex-start;
        width: 100%;
    }
    
    .order-summary__repeat-btn {
        padding: 12px 24px;
        width: 100%;
    }
    
    .order-success-page__additional-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .order-success-page__button {
        width: 100%;
        max-width: 280px;
    }
}
</style>

