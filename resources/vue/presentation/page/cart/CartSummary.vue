<script setup lang="ts">
import { onMounted, onUnmounted, ref, computed } from "vue";
import { useCartSummary } from "../../../composables/useCartSummary.ts";

import type { ShippingData } from "../../../domain/services/ShippingDomainService.ts";
import { isZeroPrice } from "../../../utils/priceUtils.ts";

interface Props {
    showCheckoutForm: boolean;
    isProcessingOrder?: boolean;
    shippingData?: ShippingData;
}

interface Emits {
    (e: 'toggleCheckoutForm'): void;
    (e: 'processOrder'): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Композабл для управления логикой сводки корзины
const {
    confirmationModalRef,
    isEmpty,
    totalAmount,
    shippingMethodDisplay,
    shippingAddressDisplay,
    shippingSchedule,
    formatPrice,
    toggleCheckoutForm,
    processOrder,
    handlePhoneConfirmed,
    initializeEventListeners,
    cleanupEventListeners
} = useCartSummary(props, emit);

// Локальное состояние для формы
const selectedShipping = ref('pickup');
const selectedPayment = ref('cashless');
const innValue = ref('');
const kppValue = ref('');
const shippingCity = ref('');
const shippingAddress = ref('');

// Вычисляемые свойства
const itemsCount = computed(() => {
    // Здесь должна быть логика подсчета количества товаров
    return 2; // Заглушка
});

const isPickupSelected = computed(() => selectedShipping.value === 'pickup');
const isTerminalSelected = computed(() => selectedShipping.value === 'terminal');

// Методы для обработки форм
const handleShippingChange = (method: string) => {
    selectedShipping.value = method;
    // Очищаем поля при смене способа доставки
    if (method === 'pickup') {
        shippingCity.value = '';
        shippingAddress.value = '';
    }
};

const handlePaymentChange = (method: string) => {
    selectedPayment.value = method;
};

// Подписка на события
onMounted(() => {
    initializeEventListeners();
});

onUnmounted(() => {
    cleanupEventListeners();
});
</script>

<template>
    <div class="cart-summary">
        <!-- Сообщение о пустой корзине -->
        <div v-if="isEmpty" class="cart-summary__empty">
            Для оформления заказа добавьте товары в корзину.
        </div>

        <!-- Сводка по корзине -->
        <div v-if="!isEmpty" class="cart-summary__content">
            <!-- Информационное сообщение -->
            <div class="cart-summary__info">
                Часть товаров доступна только под заказ — после оформления наш менеджер свяжется с вами и предложит варианты заказа.
            </div>

            <!-- Итого -->
            <div class="cart-summary__section">
                <div class="cart-summary__total">
                    <div class="cart-summary__total-label">{{ itemsCount }} товара</div>
                    <div class="cart-summary__total-value">
                        <span v-if="isZeroPrice(totalAmount)">Под заказ</span>
                        <span v-else>{{ formatPrice(totalAmount) }}</span>
                    </div>
                </div>
            </div>

            <!-- Доставка -->
            <div class="cart-summary__section">
                <div class="cart-summary__section-title">Доставка</div>
                
                <!-- Самовывоз -->
                <div class="cart-summary__option" 
                     :class="{ 'cart-summary__option--selected': isPickupSelected }"
                     @click="handleShippingChange('pickup')">
                    <div class="cart-summary__option-header">
                        <div class="cart-summary__option-content">
                            <div class="cart-summary__option-radio">
                                <input type="radio" 
                                       name="shipping_method"
                                       value="pickup"
                                       :checked="isPickupSelected" 
                                       @change="handleShippingChange('pickup')"
                                       class="cart-summary__radio">
                                <img :src="isPickupSelected ? '/assets/icons/cart/RadioCheck.svg' : '/assets/icons/cart/RadioCheckOff.svg'" 
                                     alt="Radio button" 
                                     class="cart-summary__radio-icon">
                            </div>
                            <div class="cart-summary__option-info">
                                <div class="cart-summary__option-title">Самовывоз</div>
                                <div class="cart-summary__option-subtitle">Ростов‑на-Дону: ул. Менжинского 2M</div>
                            </div>
                        </div>
                        <div class="cart-summary__option-price cart-summary__option-price--free">Бесплатно</div>
                    </div>
                </div>

                <!-- Доставка до терминала -->
                <div class="cart-summary__option" 
                     :class="{ 'cart-summary__option--selected': isTerminalSelected }"
                     @click="handleShippingChange('terminal')">
                    <div class="cart-summary__option-header">
                        <div class="cart-summary__option-content">
                            <div class="cart-summary__option-radio">
                                <input type="radio" 
                                       name="shipping_method"
                                       value="terminal"
                                       :checked="isTerminalSelected" 
                                       @change="handleShippingChange('terminal')"
                                       class="cart-summary__radio">
                                <img :src="isTerminalSelected ? '/assets/icons/cart/RadioCheck.svg' : '/assets/icons/cart/RadioCheckOff.svg'" 
                                     alt="Radio button" 
                                     class="cart-summary__radio-icon">
                            </div>
                            <div class="cart-summary__option-info">
                                <div class="cart-summary__option-title">Доставка до терминала транспортной компании</div>
                            </div>
                        </div>
                        <div class="cart-summary__option-price cart-summary__option-price--paid">1 000 ₽</div>
                    </div>

                    <!-- Аккордеон с полями для доставки до терминала -->
                    <div v-if="isTerminalSelected" class="cart-summary__accordion">
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="shippingCity" 
                                   placeholder="Ваш город*" 
                                   class="cart-summary__input">
                        </div>
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="shippingAddress" 
                                   placeholder="Адрес доставки*" 
                                   class="cart-summary__input">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Оплата -->
            <div class="cart-summary__section">
                <div class="cart-summary__section-title">Оплата</div>
                
                <div class="cart-summary__payment-option cart-summary__payment-option--selected">
                    <div class="cart-summary__option-content">
                        <div class="cart-summary__option-radio">
                            <input type="radio" 
                                   name="payment_method"
                                   value="cashless"
                                   :checked="selectedPayment === 'cashless'" 
                                   @change="handlePaymentChange('cashless')"
                                   class="cart-summary__radio">
                            <img :src="selectedPayment === 'cashless' ? '/assets/icons/cart/RadioCheck.svg' : '/assets/icons/cart/RadioCheckOff.svg'" 
                                 alt="Radio button" 
                                 class="cart-summary__radio-icon">
                        </div>
                        <div class="cart-summary__option-info">
                            <div class="cart-summary__option-title">Безналичный расчёт для юридических лиц</div>
                        </div>
                    </div>

                    <!-- Поля ввода -->
                    <div class="cart-summary__form-fields">
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="innValue" 
                                   placeholder="ИНН*" 
                                   class="cart-summary__input">
                        </div>
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="kppValue" 
                                   placeholder="КПП*" 
                                   class="cart-summary__input">
                        </div>
                        <div class="cart-summary__form-info">
                            Подтверждение заказа придёт на почту. Менеджер свяжется с вами для уточнения деталей.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Кнопка заказа -->
            <div class="cart-summary__actions">
                <button class="cart-summary__order-btn" @click="processOrder" :disabled="isProcessingOrder">
                    <span v-if="!isProcessingOrder">Оставить заявку</span>
                    <span v-else>Обрабатываем заказ...</span>
                </button>
                
                <div class="cart-summary__footer">
                    <div class="cart-summary__footer-link">
                        Полные условия оплаты
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                            <path d="M6 4L10 8L6 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="cart-summary__footer-text">Цена включает НДС</div>
                </div>
            </div>
        </div>
    </div>
</template>


