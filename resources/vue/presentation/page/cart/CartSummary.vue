<script setup lang="ts">
import { onMounted, onUnmounted, ref, computed } from "vue";
import { useCartSummary } from "../../../composables/useCartSummary.ts";
import { useCartManagement } from "../../../composables/useCartManagement.ts";
import Toast from "../../components/ui/Toast.vue";
import OrderConfirmationModal from "../../components/modal/OrderConfirmationModal.vue";

import type { ShippingData } from "../../../domain/services/ShippingDomainService.ts";
import { isZeroPrice } from "../../../utils/priceUtils.ts";

interface Props {
    isProcessingOrder?: boolean;
    shippingData?: ShippingData;
}

interface Emits {
    (e: 'processOrder', orderData?: {
        firstName: string;
        lastName: string;
        email: string;
        phone: string;
        code: string;
        shipping: {
            method: string;
            city: string;
            address: string;
        };
        payment: {
            method: string;
            inn: string;
            kpp: string;
        };
    }): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Композабл для управления логикой сводки корзины
const {
    confirmationModalRef,
    isEmpty,
    totalAmount,
    formatPrice,
    processOrder: processOrderFromComposable,
    handlePhoneConfirmed,
    initializeEventListeners,
    cleanupEventListeners
} = useCartSummary(props, emit);

// Получаем доступ к управлению корзиной для itemsCount
const cartManagement = useCartManagement();

// Локальное состояние для формы
const selectedShipping = ref('pickup');
const selectedPayment = ref('cashless');
const innValue = ref('');
const kppValue = ref('');
const shippingCity = ref('');
const shippingAddress = ref('');

// Состояние валидации
const showToast = ref(false);
const showModal = ref(false);
const validationErrors = ref({
    inn: false,
    kpp: false,
    shippingCity: false,
    shippingAddress: false
});

// Вычисляемые свойства
const itemsCount = computed(() => cartManagement.itemsCount.value);

// Функция для склонения слова "товар"
const getItemsText = computed(() => {
    const count = itemsCount.value;
    const lastDigit = count % 10;
    const lastTwoDigits = count % 100;

    if (lastTwoDigits >= 11 && lastTwoDigits <= 19) {
        return `${count} товаров`;
    }

    if (lastDigit === 1) {
        return `${count} товар`;
    }

    if (lastDigit >= 2 && lastDigit <= 4) {
        return `${count} товара`;
    }

    return `${count} товаров`;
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

// Функции валидации
const validateForm = (): boolean => {
    // Сброс ошибок
    validationErrors.value = {
        inn: false,
        kpp: false,
        shippingCity: false,
        shippingAddress: false
    };

    let hasErrors = false;

    // Проверка обязательных полей оплаты
    if (!innValue.value.trim()) {
        validationErrors.value.inn = true;
        hasErrors = true;
    }
    
    if (!kppValue.value.trim()) {
        validationErrors.value.kpp = true;
        hasErrors = true;
    }

    // Проверка полей доставки до терминала
    if (isTerminalSelected.value) {
        if (!shippingCity.value.trim()) {
            validationErrors.value.shippingCity = true;
            hasErrors = true;
        }
        
        if (!shippingAddress.value.trim()) {
            validationErrors.value.shippingAddress = true;
            hasErrors = true;
        }
    }

    return !hasErrors;
};

const handleProcessOrder = () => {
    if (!validateForm()) {
        showToast.value = true;
        return;
    }
    
    // Если валидация прошла успешно, показываем модальное окно
    showModal.value = true;
};

const closeToast = () => {
    showToast.value = false;
};

const closeModal = () => {
    showModal.value = false;
};

const handleOrderConfirmation = async (orderData: {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    code: string;
}) => {
    try {
        const fullOrderData = {
            firstName: orderData.firstName,
            lastName: orderData.lastName,
            email: orderData.email,
            phone: orderData.phone,
            code: orderData.code,
            shipping: {
                method: selectedShipping.value,
                city: shippingCity.value,
                address: shippingAddress.value
            },
            payment: {
                method: selectedPayment.value,
                inn: innValue.value,
                kpp: kppValue.value
            }
        };
        
        console.log('Подтверждение заказа:', fullOrderData);
        console.log('Вызываем emit processOrder с данными:', fullOrderData);
        
        // Закрываем модальное окно
        showModal.value = false;
        
        // Передаем данные в родительский компонент
        emit('processOrder', fullOrderData);
        
        console.log('emit processOrder выполнен');
        
    } catch (error) {
        console.error('Ошибка при подтверждении заказа:', error);
    }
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
                    <div class="cart-summary__total-label">{{ getItemsText }}</div>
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
                                   :class="['cart-summary__input', { 'cart-summary__input--error': validationErrors.shippingCity }]">
                        </div>
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="shippingAddress" 
                                   placeholder="Адрес доставки*" 
                                   :class="['cart-summary__input', { 'cart-summary__input--error': validationErrors.shippingAddress }]">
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
                                   :class="['cart-summary__input', { 'cart-summary__input--error': validationErrors.inn }]">
                        </div>
                        <div class="cart-summary__field">
                            <input type="text" 
                                   v-model="kppValue" 
                                   placeholder="КПП*" 
                                   :class="['cart-summary__input', { 'cart-summary__input--error': validationErrors.kpp }]">
                        </div>
                        <div class="cart-summary__form-info">
                            Подтверждение заказа придёт на почту. Менеджер свяжется с вами для уточнения деталей.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Кнопка заказа -->
            <div class="cart-summary__actions">
                <button class="cart-summary__order-btn" @click="handleProcessOrder" :disabled="isProcessingOrder">
                    <span v-if="!isProcessingOrder">Оставить заявку</span>
                    <span v-else>Обрабатываем заказ...</span>
                </button>
                
                <div class="cart-summary__footer">
                    <a href="/delivery" class="cart-summary__footer-link">
                        Полные условия оплаты
                        <img src="/assets/icons/ui/arrow-right.svg" alt="" class="cart-summary__footer-arrow">
                    </a>
                    <div class="cart-summary__footer-text">Цена включает НДС</div>
                </div>
            </div>
        </div>

        <!-- Toast для ошибок валидации -->
        <Toast 
            v-if="showToast"
            type="error"
            title="Заполните обязательные поля"
            message="Пожалуйста, заполните все поля, отмеченные звёздочкой (*)"
            @close="closeToast"
        />

        <!-- Модальное окно подтверждения заказа -->
        <OrderConfirmationModal
            :is-visible="showModal"
            @close="closeModal"
            @confirm="handleOrderConfirmation"
        />
    </div>
</template>


