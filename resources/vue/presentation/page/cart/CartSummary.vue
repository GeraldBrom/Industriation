<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from "vue";
import { useCartManagement } from "../../../composables/useCartManagement.ts";
import { useAuthStore } from "../../../stores/authStore.ts";
import AuthModal from "../../components/modal/AuthModal.vue";

interface Props {
    showCheckoutForm: boolean;
    isProcessingOrder?: boolean;
    shippingData?: {
        method: string;
        city: string;
        address: string;
    };
}

interface Emits {
    (e: 'toggleCheckoutForm'): void;
    (e: 'processOrder'): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Composables and stores
const cartManagement = useCartManagement();
const authStore = useAuthStore();

// Состояние для модального окна подтверждения номера
const confirmationModalRef = ref<InstanceType<typeof AuthModal> | null>(null);

// Computed properties from cart management
const isEmpty = computed(() => cartManagement.isEmpty.value);
const totalAmount = computed(() => cartManagement.totalAmount.value);

// Вычисляемое свойство для отображения способа доставки
const shippingMethodDisplay = computed(() => {
    if (!props.shippingData) return 'Самовывоз';
    
    switch (props.shippingData.method) {
        case 'pickup.pickup':
            return 'Самовывоз';
        case 'othershipping.othershipping':
            return 'До адреса';
        default:
            return 'Самовывоз';
    }
});

// Вычисляемое свойство для отображения адреса доставки
const shippingAddressDisplay = computed(() => {
    if (!props.shippingData) return 'Ростов-на-Дону: ул. Менжинского, д. 2м';
    
    switch (props.shippingData.method) {
        case 'pickup.pickup':
            return 'Ростов-на-Дону: ул. Менжинского, д. 2м';
        case 'othershipping.othershipping':
            // Если данные о доставке заполнены, показываем их
            if (props.shippingData.city && props.shippingData.address) {
                return `${props.shippingData.city}: ${props.shippingData.address}`;
            }
            // Если данные не заполнены, показываем placeholder
            return 'Укажите город и адрес доставки';
        default:
            return 'Ростов-на-Дону: ул. Менжинского, д. 2м';
    }
});

const toggleCheckoutForm = () => {
    emit('toggleCheckoutForm');
};

const processOrder = () => {
    // Проверяем авторизацию пользователя
    if (authStore.isAuthenticated) {
        // Пользователь авторизован - сразу оформляем заказ
        emit('processOrder');
    } else {
        // Пользователь не авторизован - показываем модальное окно для подтверждения номера (режим регистрации)
        if (confirmationModalRef.value) {
            confirmationModalRef.value.openModal();
        }
    }
};

// Обработчик успешного подтверждения номера
const handlePhoneConfirmed = () => {
    // После подтверждения номера продолжаем с оформлением заказа
    emit('processOrder');
};

// Обработчик глобального события подтверждения номера
const handleGlobalPhoneConfirmed = (event: Event) => {
    const customEvent = event as CustomEvent;
    // Номер телефона подтвержден
    
    // Проверяем режим подтверждения
    const mode = customEvent.detail?.mode;
    if (mode === 'registration') {
        // Режим регистрации - номер подтвержден без авторизации, продолжаем оформление заказа
        // Продолжение оформления заказа после регистрации по номеру телефона
    } else if (mode === 'confirmation') {
        // Режим подтверждения - пользователь был авторизован
        // Продолжение оформления заказа после подтверждения номера
    }
    
    handlePhoneConfirmed();
};

// Подписка на событие подтверждения номера
onMounted(() => {
    document.addEventListener('phoneConfirmed', handleGlobalPhoneConfirmed as EventListener);
});

onUnmounted(() => {
    document.removeEventListener('phoneConfirmed', handleGlobalPhoneConfirmed as EventListener);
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
                        {{ totalAmount.toLocaleString() }} ₽
                    </div>
                </div>
                <div class="cart-summary__row cart-summary__row--secondary">
                    <div class="cart-summary__label">Товаров на сумму</div>
                    <div class="cart-summary__value">{{ totalAmount.toLocaleString() }} ₽</div>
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
                <div class="cart-summary__row cart-summary__row--secondary">Будни, с 8:00 до 17:00</div>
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


