<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { ApiAuth } from '../../../infrastructure/api/ApiAuth';

interface Props {
    isVisible: boolean;
}

interface Emits {
    (e: 'close'): void;
    (e: 'confirm', data: {
        firstName: string;
        lastName: string;
        email: string;
        phone: string;
        code: string;
    }): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// API сервис
const authApi = new ApiAuth();

// Состояние формы
const firstName = ref('');
const lastName = ref('');
const email = ref('');
const phone = ref('');
const code = ref(['', '', '', '']);

// Состояние для отправки кода
const isCodeSent = ref(false);
const isLoading = ref(false);
const canResend = ref(false);
const timeLeft = ref(60);

// Валидация
const validationErrors = ref({
    firstName: false,
    lastName: false,
    email: false,
    phone: false,
    code: false
});

// Вычисляемые свойства
const isFormValid = computed(() => {
    return firstName.value.trim() && 
           lastName.value.trim() && 
           email.value.trim() && 
           phone.value.trim() &&
           (isCodeSent.value ? code.value.every(digit => digit) : true);
});

const fullCode = computed(() => code.value.join(''));

// Методы
const closeModal = () => {
    emit('close');
};

const validateForm = (): boolean => {
    validationErrors.value = {
        firstName: !firstName.value.trim(),
        lastName: !lastName.value.trim(),
        email: !email.value.trim() || !isValidEmail(email.value),
        phone: !phone.value.trim() || !isValidPhone(phone.value),
        code: isCodeSent.value && !code.value.every(digit => digit)
    };

    return !Object.values(validationErrors.value).some(error => error);
};

const isValidEmail = (email: string): boolean => {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
};

const isValidPhone = (phone: string): boolean => {
    const cleanPhone = phone.replace(/\D/g, '');
    return cleanPhone.length >= 10;
};

const formatPhone = (value: string) => {
    const cleaned = value.replace(/\D/g, '');
    const match = cleaned.match(/^(\d{1})(\d{3})(\d{3})(\d{2})(\d{2})$/);
    if (match) {
        return `+${match[1]} (${match[2]}) ${match[3]}-${match[4]}-${match[5]}`;
    }
    return value;
};

const handlePhoneInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = target.value.replace(/\D/g, '');
    if (value.length <= 11) {
        phone.value = formatPhone(value);
    }
};

const sendCode = async () => {
    if (!validateForm() || isLoading.value) return;

    isLoading.value = true;
    
    try {
        // Очищаем номер телефона от форматирования для API
        const cleanPhone = phone.value.replace(/\D/g, '');
        const formattedPhone = `+${cleanPhone}`;
        
        // Отправляем код через API
        await authApi.sendCode(formattedPhone);
        
        isCodeSent.value = true;
        startTimer();
        
        console.log('SMS код успешно отправлен на номер:', formattedPhone);
    } catch (error: any) {
        console.error('Ошибка отправки кода:', error);
        
        // Показываем пользователю понятное сообщение об ошибке
        const errorMessage = error?.response?.data?.message || error?.message || 'Не удалось отправить код. Попробуйте позже.';
        alert(errorMessage);
    } finally {
        isLoading.value = false;
    }
};

const startTimer = () => {
    timeLeft.value = 60;
    canResend.value = false;
    
    const timer = setInterval(() => {
        timeLeft.value--;
        if (timeLeft.value <= 0) {
            canResend.value = true;
            clearInterval(timer);
        }
    }, 1000);
};

const resendCode = () => {
    if (canResend.value) {
        sendCode();
    }
};

const handleCodeInput = (index: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    let value = target.value.replace(/\D/g, '');

    if (value.length > 1) {
        value = value.charAt(0);
    }

    code.value[index] = value;
    target.value = value;

    // Автоматический переход к следующему полю
    if (value && index < 3) {
        const nextInput = document.querySelector(`.code-input-${index + 1}`) as HTMLInputElement;
        if (nextInput) {
            nextInput.focus();
        }
    }
};

const handleCodeKeydown = (index: number, event: KeyboardEvent) => {
    if (event.key === 'Backspace' && !code.value[index] && index > 0) {
        const prevInput = document.querySelector(`.code-input-${index - 1}`) as HTMLInputElement;
        if (prevInput) {
            prevInput.focus();
        }
    }
};

const confirmOrder = () => {
    if (!validateForm()) return;

    // Очищаем номер телефона от всех символов кроме цифр
    const cleanPhone = phone.value.replace(/\D/g, '');
    
    // Нормализуем российский номер для API заказов
    let normalizedPhone = cleanPhone;
    if (cleanPhone.length === 11 && cleanPhone.startsWith('8')) {
        // Заменяем 8 на 7 для российских номеров
        normalizedPhone = '7' + cleanPhone.substring(1);
    } else if (cleanPhone.length === 10) {
        // Добавляем 7 если номер без кода страны
        normalizedPhone = '7' + cleanPhone;
    }

    emit('confirm', {
        firstName: firstName.value,
        lastName: lastName.value,
        email: email.value,
        phone: normalizedPhone, // Отправляем в формате 7XXXXXXXXXX
        code: fullCode.value
    });
};

// Обработка клавиши Escape
const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        closeModal();
    }
};

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div v-if="isVisible" class="modal-overlay" @click="closeModal">
            <div class="modal-content" @click.stop>
                <!-- Информационное сообщение -->
                <div class="modal-info">
                    Последний шаг — подтвердите свой номер телефона через SMS-код.
                </div>

                <!-- Форма -->
                <div class="modal-form">
                    <!-- Первая строка: Имя и Фамилия -->
                    <div class="form-row">
                        <div class="form-field">
                            <input 
                                type="text" 
                                v-model="firstName"
                                placeholder="Имя*"
                                :class="{ 'error': validationErrors.firstName }"
                                class="form-input"
                            >
                        </div>
                        <div class="form-field">
                            <input 
                                type="text" 
                                v-model="lastName"
                                placeholder="Фамилия*"
                                :class="{ 'error': validationErrors.lastName }"
                                class="form-input"
                            >
                        </div>
                    </div>

                    <!-- Вторая строка: Email и Телефон -->
                    <div class="form-row">
                        <div class="form-field">
                            <input 
                                type="email" 
                                v-model="email"
                                placeholder="Адрес электронной почты*"
                                :class="{ 'error': validationErrors.email }"
                                class="form-input"
                            >
                        </div>
                        <div class="form-field phone-field">
                            <div class="phone-input-wrapper">
                                <input 
                                    type="text" 
                                    :value="phone"
                                    @input="handlePhoneInput"
                                    placeholder="Телефон*"
                                    :class="{ 'error': validationErrors.phone }"
                                    class="form-input phone-input"
                                    :disabled="isCodeSent"
                                >
                                <button 
                                    v-if="!isCodeSent"
                                    @click="sendCode"
                                    :disabled="isLoading || !phone.trim()"
                                    class="send-code-btn"
                                >
                                    {{ isLoading ? 'Отправляем...' : 'Получить код' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Поля для ввода кода (показываются после отправки) -->
                    <div v-if="isCodeSent" class="code-section">
                        <div class="code-title">Введите код подтверждения из СМС</div>
                        <div class="code-inputs">
                            <input
                                v-for="(digit, index) in code"
                                :key="index"
                                type="text"
                                :value="digit"
                                @input="handleCodeInput(index, $event)"
                                @keydown="handleCodeKeydown(index, $event)"
                                :class="['code-input', `code-input-${index}`, { 'error': validationErrors.code }]"
                                maxlength="1"
                                inputmode="numeric"
                            >
                        </div>
                        <div class="resend-section">
                            <span>Не получили код?</span>
                            <button 
                                v-if="canResend"
                                @click="resendCode"
                                class="resend-btn"
                            >
                                Отправить повторно
                            </button>
                            <span v-else class="timer">
                                Повторная отправка через {{ timeLeft }} сек
                            </span>
                        </div>
                    </div>

                    <!-- Кнопки действий -->
                    <div class="modal-actions">
                        <button @click="closeModal" class="cancel-btn">
                            Отмена
                        </button>
                        <button 
                            @click="confirmOrder"
                            :disabled="!isFormValid"
                            class="confirm-btn"
                        >
                            Подтвердить заказ
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped lang="scss">
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}

.modal-content {
    background: white;
    border-radius: 16px;
    padding: 16px;
    max-width: 768px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 32px;
}

.modal-info {
    background: #e0f3ff;
    padding: 16px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 400;
    color: black;
    text-align: center;
    line-height: 1.4;
}

.modal-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.form-row {
    display: flex;
    gap: 16px;
    
    @media (max-width: 768px) {
        flex-direction: column;
    }
}

.form-field {
    flex: 1;
    position: relative;
    
    &.phone-field {
        display: flex;
        flex-direction: column;
    }
}

.form-input {
    width: 100%;
    padding: 16px;
    border: 1px solid #b3b3b3;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: black;
    background: white;
    box-sizing: border-box;
    transition: border-color 0.2s ease;

    &::placeholder {
        color: #b3b3b3;
    }

    &:focus {
        outline: none;
        border-color: #009afe;
    }

    &.error {
        border-color: #ff7171;
    }
}

.phone-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    height: 48px; // Задаем высоту контейнера
}

.phone-input {
    flex: 1;
    padding-right: 140px; // Оставляем место для кнопки
    height: 100%; // Занимаем всю высоту контейнера
    border: 1px solid #b3b3b3;
    border-radius: 8px;
    padding-left: 16px;
    padding-top: 0;
    padding-bottom: 0;
    font-size: 14px;
    font-weight: 500;
    color: black;
    background: white;
    box-sizing: border-box;
    transition: border-color 0.2s ease;

    &::placeholder {
        color: #b3b3b3;
    }

    &:focus {
        outline: none;
        border-color: #009afe;
    }

    &.error {
        border-color: #ff7171;
    }
}

.send-code-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: #009afe;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.2s ease;
    height: 32px;
    z-index: 10; // Убеждаемся что кнопка поверх поля ввода

    &:hover:not(:disabled) {
        background: #007acc;
    }

    &:disabled {
        background: #ccc;
        cursor: not-allowed;
    }
}

.code-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    padding: 0;
    width: 100%;
}

.code-title {
    font-size: 14px;
    font-weight: 600;
    color: #222222;
    text-align: center;
    margin: 0;
}

.code-inputs {
    display: flex;
    gap: 8px;
    justify-content: center;
}

.code-input {
    width: 40px;
    height: 40px;
    text-align: center;
    font-size: 16px;
    font-weight: 600;
    border: 1px solid #b3b3b3;
    border-radius: 8px;
    background: #f5f5f5;
    transition: all 0.2s ease;
    color: #222222;

    &:focus {
        outline: none;
        border-color: #009afe;
        background: white;
    }

    &.error {
        border-color: #ff7171;
        background: #fff5f5;
    }
}

.resend-section {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 14px;
    color: #222222;
}

.resend-btn {
    background: none;
    color: #009afe;
    border: none;
    font-size: 14px;
    cursor: pointer;
    text-decoration: underline;
    padding: 0;
    font-weight: normal;

    &:hover {
        color: #007acc;
    }
}

.timer {
    font-size: 14px;
    color: #222222;
}

.modal-actions {
    display: flex;
    gap: 16px;
    justify-content: flex-end;
    padding-top: 16px;
    border-top: 1px solid #e5e5e5;

    @media (max-width: 768px) {
        flex-direction: column;
    }
}

.cancel-btn {
    background: none;
    color: #666;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 12px 24px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;

    &:hover {
        background: #f5f5f5;
        border-color: #bbb;
    }
}

.confirm-btn {
    background: #009afe;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 24px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s ease;

    &:hover:not(:disabled) {
        background: #007acc;
    }

    &:disabled {
        background: #ccc;
        cursor: not-allowed;
    }
}
</style>
