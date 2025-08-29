<script setup lang="ts">
import { onMounted, onUnmounted } from "vue";
import { useCartSummary } from "../../../composables/useCartSummary.ts";
import AuthModal from "../../components/modal/AuthModal.vue";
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
            <div class="cart-summary__total">
                <div class="cart-summary__row cart-summary__row--main">
                    <div class="cart-summary__label">Итого</div>
                    <div class="cart-summary__value">
                        <span v-if="isZeroPrice(totalAmount)">Под заказ</span>
                        <span v-else>{{ formatPrice(totalAmount) }}</span>
                    </div>
                </div>
                <div class="cart-summary__row cart-summary__row--secondary">
                    <div class="cart-summary__label">Товаров на сумму</div>
                    <div class="cart-summary__value">
                        <span v-if="isZeroPrice(totalAmount)">Под заказ</span>
                        <span v-else>{{ formatPrice(totalAmount) }}</span>
                    </div>
                </div>
                <div class="cart-summary__row cart-summary__row--secondary">
                    <div class="cart-summary__label">Доставка</div>
                    <div class="cart-summary__value">Бесплатно</div>
                </div>
            </div>
            
            <div class="cart-summary__delivery">
                <div class="cart-summary__delivery-row">
                    <div class="cart-summary__delivery-label">Доставка:</div>
                    <div class="cart-summary__delivery-value">
                        {{ shippingMethodDisplay }}
                    </div>
                </div>
            </div>
            
            <div class="cart-summary__schedule">
                <div class="cart-summary__row cart-summary__row--secondary">{{ shippingSchedule }}</div>
                <div class="cart-summary__row cart-summary__row--secondary">
                    {{ shippingAddressDisplay }}
                </div>
            </div>
            
            <div class="cart-summary__payment">
                <div class="cart-summary__payment-row">
                    <div class="cart-summary__payment-label">Оплата:</div>
                    <div class="cart-summary__payment-value">
                        Безналичный расчет
                    </div>
                </div>
            </div>
            
            <button v-if="!showCheckoutForm" class="cart-summary__checkout-btn" @click="toggleCheckoutForm">
                Перейти к оформлению
            </button>
            
            <button 
                v-if="showCheckoutForm" 
                class="cart-summary__checkout-btn" 
                :disabled="isProcessingOrder"
                @click="processOrder"
            >
                <span v-if="!isProcessingOrder">Оформить заказ</span>
                <span v-else>Обрабатываем заказ...</span>
            </button>
        </div>

        <!-- Модальное окно подтверждения номера телефона для неавторизованных пользователей -->
        <AuthModal 
            ref="confirmationModalRef"
            mode="registration"
            @phone-confirmed="handlePhoneConfirmed"
        />
    </div>
</template>


