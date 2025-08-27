<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from "vue";
import { useCartStore } from "../../../stores/cartStore.ts";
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

// Stores
const cartStore = useCartStore();
const authStore = useAuthStore();

// Состояние для модального окна подтверждения номера
const confirmationModalRef = ref<InstanceType<typeof AuthModal> | null>(null);

// Computed properties from cart store
const isEmpty = computed(() => cartStore.isEmpty);
const totalAmount = computed(() => cartStore.totalAmount);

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

<style scoped>
/* Правая колонка: сводка и авторизация, фиксируется при прокрутке */
.cart-summary {
    width: 350px;
    min-width: 280px;
    display: flex;
    flex-direction: column;
    position: sticky;
    top: 32px; /* Фиксация блока при прокрутке */
}

/* Сообщение о пустой корзине */
.cart-summary__empty {
    margin-bottom: 20px;
    padding: 18px 22px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f7fafc;
    color: #8b8b8b;
    font-size: 1.3rem;
}

/* Контейнер для содержимого сводки */
.cart-summary__content {
    padding: 24px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #fff;
}

/* Блок с итоговой суммой */
.cart-summary__total {
    margin-bottom: 2rem;
}

/* Блок с информацией о доставке */
.cart-summary__delivery {
    margin-bottom: 1.5rem;
}

/* Блок с расписанием */
.cart-summary__schedule {
    margin-bottom: 2rem;
}

/* Блок с информацией об оплате */
.cart-summary__payment {
    margin-bottom: 2rem;
}

/* Строка в сводке (итого, сумма) */
.cart-summary__row {
    font-size: 2.4rem;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

/* Основная строка (итого) */
.cart-summary__row--main {
    font-size: 2.4rem;
    font-weight: 600;
    color: #111;
}

/* Дополнительная информация в сводке */
.cart-summary__row--secondary {
    color: #8b8b8b;
    font-size: 1.5rem;
    margin-bottom: 1rem;
}

/* Строка доставки */
.cart-summary__delivery-row {
    display: flex;
    gap: 1rem;
    align-items: center;
}

/* Лейбл доставки */
.cart-summary__delivery-label {
    font-size: 1.5rem;
    font-weight: 600;
    color: #111;
}

/* Значение доставки */
.cart-summary__delivery-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-brand);
}

/* Строка оплаты */
.cart-summary__payment-row {
    display: flex;
    gap: 1rem;
    align-items: center;
}

/* Лейбл оплаты */
.cart-summary__payment-label {
    font-size: 1.5rem;
    font-weight: 600;
    color: #111;
}

/* Значение оплаты */
.cart-summary__payment-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-brand);
}

/* Кнопка оформления заказа */
.cart-summary__checkout-btn {
    margin-top: 2rem;
    width: 100%;
    padding: 12px 0;
    background: #1abc5b;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 18px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}

/* Эффект наведения на кнопку оформления */
.cart-summary__checkout-btn:hover:not(:disabled) {
    background: #159d4a;
}

/* Стили для отключенной кнопки */
.cart-summary__checkout-btn:disabled {
    background: #cccccc;
    cursor: not-allowed;
    opacity: 0.7;
}

/* Адаптивность */
@media (max-width: 768px) {
    .cart-summary {
        width: 100%;
        position: static;
        margin-top: 20px;
    }
    
    .cart-summary__content {
        padding: 20px;
    }
    
    .cart-summary__row--main {
        font-size: 2rem;
    }
    
    .cart-summary__row--secondary {
        font-size: 1.4rem;
    }
}
</style>
