<script setup lang="ts">
import { computed } from 'vue';
import { useAuthentication } from '../../../composables/useAuthentication';
import type { AuthMode } from '../../../domain/models/AuthStateModel';

// Определяем пропсы
interface Props {
    mode?: AuthMode;
}

// Определяем события
interface Emits {
    (e: 'phoneConfirmed', data: any): void;
}

const props = withDefaults(defineProps<Props>(), {
    mode: 'login'
});

const emit = defineEmits<Emits>();

// Инициализируем composable
const {
    state,
    isPhoneValid,
    getPhoneError,
    shouldFloatLabel,
    openModal,
    closeModal,
    handlePhoneInput,
    handleCodeInput,
    handleCodePaste,
    sendCode,
    verifyCode,
    resendCode,
    backToPhone,
    formatTime,
    setPhoneInputFocused,
    focusCodeInput
} = useAuthentication(props.mode);

// Вычисляемые свойства для адаптации интерфейса под режим
const modalTitle = computed(() => {
    switch (state.value.mode) {
        case 'confirmation':
            return 'Подтверждение номера телефона';
        case 'registration':
            return 'Подтверждение номера для заказа';
        default:
            return 'Вход/Регистрация';
    }
});

const submitButtonText = computed(() => {
    if (state.value.isLoading) {
        return 'Отправляем...';
    }
    return 'Получить код';
});



// Обработчики событий
const closeOnOverlay = (event: MouseEvent) => {
    if (event.target === event.currentTarget) {
        closeModal();
    }
};

const handlePhoneKeydown = (event: KeyboardEvent) => {
    const allowedKeys = [
        "Backspace", "Delete", "Tab", "Escape", "Enter",
        "ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown",
        "Home", "End", "PageUp", "PageDown",
    ];

    if (allowedKeys.includes(event.key) || event.ctrlKey || event.metaKey) {
        return;
    }

    if (!/^[0-9]$/.test(event.key)) {
        event.preventDefault();
        return;
    }

    const currentValue = state.value.phone.replace(/\D/g, "");
    if (currentValue.length >= 11) {
        event.preventDefault();
    }
};

const handlePhonePaste = (event: ClipboardEvent) => {
    event.preventDefault();
    const pastedText = event.clipboardData?.getData("text/plain") || "";
    handlePhoneInput(pastedText);
};

const onCodeInput = (index: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = target.value.replace(/\D/g, "");

    if (value.length > 1) {
        const digits = value.split("");
        for (let i = 0; i < 4 && i < digits.length; i++) {
            if (index + i < 4) {
                handleCodeInput(index + i, digits[i]);
            }
        }
        const nextIndex = Math.min(index + digits.length, 3);
        focusCodeInput(nextIndex);
    } else {
        handleCodeInput(index, value);
        if (value && index < 3) {
            focusCodeInput(index + 1);
        }
    }
};

const onCodeKeydown = (index: number, event: KeyboardEvent) => {
    if (event.key === "Backspace") {
        if (state.value.code[index]) {
            handleCodeInput(index, "");
            if (index > 0) {
                focusCodeInput(index - 1);
            }
        } else if (index > 0) {
            focusCodeInput(index - 1);
        }
    }

    if (event.key === "ArrowLeft" && index > 0) {
        focusCodeInput(index - 1);
    }

    if (event.key === "ArrowRight" && index < 3) {
        focusCodeInput(index + 1);
    }
};

const onCodePaste = (index: number, event: ClipboardEvent) => {
    event.preventDefault();
    const pastedText = event.clipboardData?.getData("text/plain") || "";
    handleCodePaste(index, pastedText);
    
    const digits = pastedText.replace(/\D/g, "").split("");
    const nextIndex = Math.min(index + digits.length, 3);
    focusCodeInput(nextIndex);
};

// Экспортируем методы для использования извне
defineExpose({
    open: openModal,
    close: closeModal,
    openModal,
    closeModal,
});
</script>

<template>
    <Teleport to="body">
        <div v-if="state.isOpen" class="modal-overlay" @click="closeOnOverlay">
        <div class="modal-content" @click.stop>
            <!-- Заголовок -->
            <div class="modal-header">
                <h3 class="modal-title">{{ modalTitle }}</h3>
                <button class="modal-close" @click="closeModal" type="button">✕</button>
            </div>

            <div class="modal-body">
                <form
                    @submit.prevent="state.currentStep === 'phone' ? sendCode() : verifyCode()"
                    class="login-form"
                >
                    <!-- Поле ввода номера телефона -->
                    <div class="form-group">
                        <div class="phone-input-container">
                            <div class="floating-input-container">
                                <input
                                    type="tel"
                                    :value="state.phone"
                                    class="form-control phone-input"
                                    :class="{
                                        error: state.errors.phone || getPhoneError,
                                        valid: isPhoneValid && !state.errors.phone && !getPhoneError,
                                        'has-value': shouldFloatLabel,
                                    }"
                                    required
                                    autocomplete="tel"
                                    @input="(e) => handlePhoneInput((e.target as HTMLInputElement).value)"
                                    @keydown="handlePhoneKeydown"
                                    @focus="setPhoneInputFocused(true)"
                                    @blur="setPhoneInputFocused(false)"
                                    @paste="handlePhonePaste"
                                    :disabled="state.currentStep === 'code'"
                                />
                                <label
                                    class="floating-label"
                                    :class="{ floated: shouldFloatLabel }"
                                >
                                    Контактный телефон
                                </label>
                            </div>
                            <button
                                v-if="state.currentStep === 'phone'"
                                type="submit"
                                class="btn btn-primary phone-submit-btn"
                                :disabled="state.isLoading || !isPhoneValid || state.isBlocked"
                            >
                                {{ submitButtonText }}
                            </button>
                            <button
                                v-if="state.currentStep === 'code'"
                                type="button"
                                class="btn btn-link change-phone-btn"
                                @click="backToPhone"
                            >
                                Изменить телефон
                            </button>
                        </div>
                        <div v-if="state.errors.phone || getPhoneError || (state.isBlocked && state.blockTimeLeft > 0)" class="error-message">
                            <span v-if="!state.isBlocked">{{ state.errors.phone || getPhoneError }}</span>
                            <div v-if="state.isBlocked && state.blockTimeLeft > 0" class="block-timer">
                                Слишком много попыток. Повторите через {{ formatTime(state.blockTimeLeft) }}
                            </div>
                        </div>
                    </div>

                    <!-- Поля ввода кода -->
                    <div v-if="state.currentStep === 'code'" class="form-group">
                        <p class="code-title">
                            Введите код подтверждения из СМС
                        </p>
                        <div class="code-input-container">
                            <input
                                v-for="(digit, index) in state.code"
                                :key="index"
                                type="text"
                                :value="digit"
                                :class="[`form-control code-input code-input-${index}`, { error: state.errors.code }]"
                                placeholder=""
                                maxlength="1"
                                autocomplete="one-time-code"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                required
                                @input="onCodeInput(index, $event)"
                                @keydown="onCodeKeydown(index, $event)"
                                @paste="onCodePaste(index, $event)"
                            />
                            <div class="resend-btn-container">
                                <div>
                                    <button
                                        type="button"
                                        class="btn btn-link resend-btn"
                                        :disabled="!state.canResend || state.isResending"
                                        @click="resendCode"
                                    >
                                        {{ state.isResending ? "Отправляем..." : "Отправить повторно" }}
                                    </button>
                                </div>
                                <div v-if="!state.canResend" class="timer">
                                    через {{ formatTime(state.timeLeft) }} секунд
                                </div>
                            </div>
                        </div>
                        <div v-if="state.errors.code" class="error-message">
                            {{ state.errors.code }}
                        </div>
                        <div v-if="state.successMessage" class="success-message">
                            {{ state.successMessage }}
                        </div>
                    </div>
                </form>

                <div class="submit-agreement">
                    <p v-if="state.mode === 'login'">
                        Нажимая кнопку «Получить код», я соглашаюсь с условиями
                        <a href="/privacy">Политики конфиденциальности</a>
                        и
                        <a href="/terms">Пользовательского соглашения</a>
                    </p>
                    <p v-else-if="state.mode === 'confirmation'">
                        Нажимая кнопку «Получить код», я подтверждаю свой номер телефона для оформления заказа
                    </p>
                    <p v-else-if="state.mode === 'registration'">
                        Нажимая кнопку «Получить код», я подтверждаю свой номер телефона для продолжения оформления заказа
                    </p>
                </div>
            </div>
        </div>
        </div>
    </Teleport>
</template>

<style scoped>

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10001;
    padding: 20px;
    gap: 20px;
    overflow-y: auto;
    overflow-x: hidden;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 100%;
    max-width: 425px;
    padding: 28px 32px 31px 32px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-title {
    margin: 0;
    font-size: 18px;
    font-weight: bold;
    line-height: 22px;
}

.modal-close {
    position: absolute;
    right: 19px;
    top: 19px;
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: #333;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-form {
    margin-bottom: 0;
}

.form-group {
    position: relative;
    margin-bottom: 15px;
}

.form-control {
    width: 100%;
    padding: 10px 10px;
    border: 2px solid #d0d0d0;
    border-radius: 4px;
    font-size: 14px;
    box-sizing: border-box;
    height: 40px;
    box-shadow: none;
}

.form-control.error {
    border-color: #dc3545;
}

.form-control:disabled {
    background-color: #f5f5f5;
    color: #666;
    cursor: not-allowed;
}

.phone-input-container {
    display: flex;
    align-items: center;
    margin-bottom: 1.2em;
    gap: 1.2em;
}

.floating-input-container {
    position: relative;
    width: 212px;
    min-width: 0;
}

.phone-input {
    width: 212px;
    padding: 10px 10px;
    transition: all 0.2s ease;
}

.phone-input.has-value {
    padding-bottom: 8px;
}

.floating-label {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b8b8b;
    font-size: 14px;
    pointer-events: none;
    transition: all 0.2s ease;
    z-index: 1;
}

.floating-label.floated {
    top: 0;
    transform: translateY(-50%);
    font-size: 12px;
    background: white;
    padding: 0 4px;
    color: #777;
    font-weight: 500;
}

.form-control.error + .floating-label.floated {
    color: #dc3545;
}

.btn.change-phone-btn {
    white-space: nowrap;
    padding: 0 !important;
    font-size: 12px;
    border-bottom: 1px dotted;
    border-radius: 0 !important;
    min-width: auto;
    color: #777;
    width: auto;
    height: 20px !important;
    min-height: 20px !important;
}

.phone-submit-btn {
    white-space: nowrap;
    padding: 8px 16px !important;
    font-size: 14px;
    min-width: 120px !important;
    width: auto !important;
    height: 40px !important;
    flex-shrink: 0;
    box-sizing: border-box !important;
}

.submit-agreement {
    font-size: 11px;
    text-align: center;
    color: #666;
}

.submit-agreement a {
    color: #007bff;
    text-decoration: none;
}

.code-title {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 0.6em;
}



.code-input-container {
    display: flex;
    align-items: center;
    gap: 0.6em;
    width: 212px;
}

.code-input {
    flex: 0;
    min-width: 36px;
    height: 42px;
    text-align: center;
    font-size: 18px;
    letter-spacing: 2px;
    font-weight: 600;
}

.btn.resend-btn {
    white-space: nowrap;
    padding: 0 !important;
    font-size: 14px;
    min-width: auto;
    width: auto;
    color: #777;
    border-bottom: 1px dotted;
    height: 20px !important;
    border-radius: 0 !important;
    min-height: 20px !important;
}

.resend-btn-container {
    margin-left: 20px;
}

.btn {
    width: 100%;
    padding: 12px 16px;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 500;
    cursor: pointer;
    margin-top: 0 !important;
    height: 40px !important;
    min-height: 40px !important;
}

.btn-primary {
    background: #0095d8;
    color: white;
}

.btn-primary:hover:not(:disabled) {
    background: #007ad6;
}

.btn-primary:disabled {
    background: #0099ff;
    cursor: not-allowed;
}

.btn-link {
    background: none;
    text-decoration: none;
    font-size: 12px;
    padding: 8px;
    border-bottom: 1px dotted;
    width: auto;
}

.btn-link:hover:not(:disabled) {
    color: #007ad6;
}

.btn-link:disabled {
    color: #777;
    cursor: not-allowed;
}

.error-message {
    color: #dc3545;
    font-size: 14px;
    margin-top: 4px;
}

.success-message {
    color: #28a745;
    font-size: 14px;
    margin-top: 4px;
}

.timer {
    font-size: 14px;
    color: #777;
}

.block-timer {
    font-size: 14px;
    color: #ff6b6b;
    font-weight: 600;
    margin-top: 4px;
    padding: 8px 12px;
}
</style>