<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { useCheckoutForm } from '../../../composables/useCheckoutForm.ts'
import { useAuthentication } from '../../../composables/useAuthentication.ts'
import { useAuthStore } from '../../../stores/authStore.ts'
import { useCartStore } from '../../../stores/cartStore.ts'

// Определяем события для передачи данных родительскому компоненту
interface Emits {
    (e: 'shippingDataChange', data: { method: string; city: string; address: string }): void;
    (e: 'phoneConfirmed', data: any): void;
}

const emit = defineEmits<Emits>();

// Композабл для управления логикой формы оформления заказа
const {
    // Reactive state
    shippingMethod,
    shippingCity,
    shippingAddress,
    paymentInn,
    paymentKpp,
    customerFirstname,
    customerLastname,
    customerEmail,
    customerPhone,
    validationErrors,
    fieldValidation,
    
    // Computed properties
    isPickupSelected,
    isOtherShippingSelected,
    shouldShowKpp,
    hasShippingCityValue,
    hasShippingAddressValue,
    hasPaymentInnValue,
    hasPaymentKppValue,
    hasCustomerFirstnameValue,
    hasCustomerLastnameValue,
    hasCustomerEmailValue,
    hasCustomerPhoneValue,
    
    // Methods
    validateShippingForm,
    validateCustomerForm,
    getFormData,
    handleShippingMethodChange,
    handlePhoneInput,
    handleInnInput,
    handleKppInput,
    handleFieldBlur,
    initialize,
    
    // Individual field validators
    validatePaymentInnField,
    validatePaymentKppField,
    validateFirstnameField,
    validateLastnameField,
    validateEmailField,
    validatePhoneField
} = useCheckoutForm(emit)

// Состояние для checkbox авторизации (только для неавторизованных)
const enableAuth = ref(false)

// Состояние для отображения сообщения о вводе кода
const codeEnteredMessage = ref('')
const showCodeMessage = ref(false)

// Композабл для управления авторизации/подтверждения номера
// Используем статический режим 'confirmation' и будем управлять логикой внутри
const {
    state: authState,
    isPhoneValid,
    getPhoneError,
    shouldFloatLabel: shouldFloatPhoneLabel,
    handlePhoneInput: handleAuthPhoneInput,
    handleCodeInput,
    handleCodePaste,
    sendCode,
    verifyCode,
    resendCode,
    backToPhone,
    formatTime,
    setPhoneInputFocused,
    focusCodeInput
} = useAuthentication('confirmation')

// Получаем состояние авторизации и корзины
const authStore = useAuthStore()
const cartStore = useCartStore()

// Проверяем авторизацию пользователя
const isUserAuthenticated = computed(() => {
    // Проверяем authStore
    if (authStore.isAuthenticated) {
        return true
    }

    // Альтернативные способы проверки авторизации
    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token') ||
                      document.cookie.includes('auth_token=')
    
    if (authToken) {
        return true
    }
    
    // Проверка через мета-тег
    const metaAuth = document.querySelector('meta[name="user-authenticated"]')
    const hasMetaAuth = metaAuth && metaAuth.getAttribute('content') === 'true'
    if (hasMetaAuth) {
        return true
    }
    
    // Проверяем глобальную переменную Laravel
    const hasLaravelUser = typeof window !== 'undefined' && (window as any).Laravel && (window as any).Laravel.user
    if (hasLaravelUser) {
        return true
    }
    
    return false
})

// Обработчики для интеграции авторизации с полем телефона
const handlePhoneInputIntegrated = (value: string) => {
    if (isUserAuthenticated.value) {
        // Авторизованный пользователь - обычная логика формы
        const event = { target: { value } } as Event & { target: { value: string } }
        handlePhoneInput(event)
    } else {
        // Неавторизованный пользователь - используем логику авторизации/подтверждения
        handleAuthPhoneInput(value)
        // Также синхронизируем с обычным полем телефона для валидации формы
        const event = { target: { value } } as Event & { target: { value: string } }
        handlePhoneInput(event)
    }
}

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

    const currentValue = isUserAuthenticated.value ? customerPhone.value.replace(/\D/g, "") : authState.value.phone.replace(/\D/g, "");
    if (currentValue.length >= 11) {
        event.preventDefault();
    }
}

const handlePhonePaste = (event: ClipboardEvent) => {
    event.preventDefault();
    const pastedText = event.clipboardData?.getData("text/plain") || "";
    handlePhoneInputIntegrated(pastedText);
}

// Обработчики для кода подтверждения (без автоматической верификации)
const onCodeInput = (index: number, event: Event) => {
    const target = event.target as HTMLInputElement;
    let value = target.value.replace(/\D/g, "");

    // Ограничиваем до одной цифры для текущего поля
    if (value.length > 1) {
        value = value.charAt(0);
    }

    // Устанавливаем значение в состояние
    authState.value.code[index] = value;
    
    // Принудительно устанавливаем значение в поле
    target.value = value;
    
    // Автоматический переход к следующему полю
    if (value && index < 3) {
        setTimeout(() => {
            const nextInput = document.querySelector(`.checkout-form__code-input-${index + 1}`) as HTMLInputElement;
            if (nextInput) {
                nextInput.focus();
                nextInput.select();
            }
        }, 10);
    }
    
    // Проверяем, введены ли все 4 цифры
    const fullCode = authState.value.code.join('');
    if (fullCode.length === 4 && /^\d{4}$/.test(fullCode)) {
        // Показываем сообщение об успешном вводе кода (без авторизации)
        showCodeEnteredMessage();
    }
}

const onCodeKeydown = (index: number, event: KeyboardEvent) => {
    const target = event.target as HTMLInputElement;
    
    if (event.key === "Backspace") {
        // Очищаем текущее поле
        authState.value.code[index] = "";
        target.value = "";
        
        // Скрываем сообщение о введенном коде
        showCodeMessage.value = false;
        
        // Переходим к предыдущему полю
        if (index > 0) {
            setTimeout(() => {
                const prevInput = document.querySelector(`.checkout-form__code-input-${index - 1}`) as HTMLInputElement;
                if (prevInput) {
                    prevInput.focus();
                    prevInput.select();
                }
            }, 10);
        }
    }

    if (event.key === "ArrowLeft" && index > 0) {
        setTimeout(() => {
            const prevInput = document.querySelector(`.checkout-form__code-input-${index - 1}`) as HTMLInputElement;
            if (prevInput) {
                prevInput.focus();
                prevInput.select();
            }
        }, 10);
    }

    if (event.key === "ArrowRight" && index < 3) {
        setTimeout(() => {
            const nextInput = document.querySelector(`.checkout-form__code-input-${index + 1}`) as HTMLInputElement;
            if (nextInput) {
                nextInput.focus();
                nextInput.select();
            }
        }, 10);
    }
}

const onCodePaste = (index: number, event: ClipboardEvent) => {
    event.preventDefault();
    const pastedText = event.clipboardData?.getData("text/plain") || "";
    
    // Обрабатываем вставку напрямую, минуя автоматическую верификацию
    const digits = pastedText.replace(/\D/g, "").split("");
    
    for (let i = 0; i < 4 && i < digits.length; i++) {
        if (index + i < 4) {
            authState.value.code[index + i] = digits[i];
            
            // Обновляем DOM элемент
            const inputElement = document.querySelector(`.checkout-form__code-input-${index + i}`) as HTMLInputElement;
            if (inputElement) {
                inputElement.value = digits[i];
            }
        }
    }
    
    // Переходим к следующему полю после вставки
    const nextIndex = Math.min(index + digits.length, 3);
    setTimeout(() => {
        const nextInput = document.querySelector(`.checkout-form__code-input-${nextIndex}`) as HTMLInputElement;
        if (nextInput) {
            nextInput.focus();
            nextInput.select();
        }
    }, 10);
    
    // Проверяем, введены ли все 4 цифры после вставки
    const fullCode = authState.value.code.join('');
    if (fullCode.length === 4 && /^\d{4}$/.test(fullCode)) {
        showCodeEnteredMessage();
    }
}

// Функция для показа сообщения о вводе кода
const showCodeEnteredMessage = () => {
    codeEnteredMessage.value = 'Код введен! Теперь можете оформить заказ.';
    showCodeMessage.value = true;
    
    // Скрываем сообщение через 3 секунды
    setTimeout(() => {
        showCodeMessage.value = false;
    }, 3000);
}

// Вычисляемые свойства для отображения
const currentPhoneValue = computed(() => {
    return isUserAuthenticated.value ? customerPhone.value : authState.value.phone
})

const shouldShowCodeInput = computed(() => {
    return !isUserAuthenticated.value && authState.value.currentStep === 'code'
})

const shouldShowSendCodeButton = computed(() => {
    return !isUserAuthenticated.value && authState.value.currentStep === 'phone'
})

const shouldShowChangePhoneButton = computed(() => {
    return !isUserAuthenticated.value && authState.value.currentStep === 'code'
})

const submitButtonText = computed(() => {
    if (authState.value.isLoading) {
        return 'Отправляем...';
    }
    return 'Получить код';
})

// Инициализируем данные доставки при монтировании компонента
onMounted(() => {
    try {
    initialize()
    } catch (error) {
        console.error('Ошибка инициализации CheckoutForm:', error)
    }
})

// Функция для проверки валидности кода без авторизации
const isCodeValid = computed(() => {
    const code = authState.value.code.join('')
    const isValid = code.length === 4 && /^\d{4}$/.test(code)
    return isValid
})

// Функция для проверки кода через API без авторизации
const verifyCodeWithoutAuth = async () => {
    const code = authState.value.code.join('')
    if (code.length !== 4) return false
    
    const cleanPhone = authState.value.phone.replace(/\D/g, '')
    
    try {
        // Используем метод проверки номера для регистрации (без авторизации)
        const success = await authStore.verifyPhoneForRegistration(cleanPhone, code)
        return success
    } catch (error) {
        console.error('Ошибка проверки кода:', error)
        return false
    }
}

// Функция для выполнения авторизации (возвращает результат)
const performAuthenticationIfNeeded = async (): Promise<boolean> => {
    
    if (enableAuth.value && isCodeValid.value) {
        // Если checkbox включен и код введен корректно, выполняем авторизацию
        try {
            // Создаем временный режим авторизации для выполнения входа
            const cleanPhone = authState.value.phone.replace(/\D/g, '')
            const code = authState.value.code.join('')
            
            // Используем authStore напрямую для авторизации
            const success = await authStore.login(cleanPhone, code)
            
            if (success) {
                // Даем время на сохранение токена авторизации
                await new Promise(resolve => setTimeout(resolve, 1000))
                
                // Синхронизируем корзину после авторизации
                try {
                    await cartStore.syncCartOnLogin()
                } catch (cartError) {
                    console.error('Исключение при синхронизации корзины:', cartError)
                }
                
                return true
            } else {
                return false
            }
        } catch (error) {
            console.error('Исключение при авторизации:', error)
            return false
        }
    } else {
        return true // Если авторизация не нужна, возвращаем true
    }
}

// Обертка для getFormData с правильным номером телефона
const getFormDataWithCorrectPhone = () => {
    const formData = getFormData()
    
    // Для неавторизованных пользователей используем номер из authState
    if (!isUserAuthenticated.value && authState.value.phone) {
        formData.customer.phone = authState.value.phone.replace(/\D/g, '')
    }
    
    return formData
}

// Обертка для валидации клиентских данных с учетом авторизации
const validateCustomerFormWithAuth = () => {
    // Сначала синхронизируем номер телефона для неавторизованных
    if (!isUserAuthenticated.value && authState.value.phone) {
        // Временно устанавливаем номер из authState в customerPhone для валидации
        const originalPhone = customerPhone.value
        customerPhone.value = authState.value.phone
        
        const result = validateCustomerForm()
        
        // Возвращаем обратно оригинальное значение
        customerPhone.value = originalPhone
        
        return result
    }
    
    return validateCustomerForm()
}

// Экспорт данных для родительского компонента
defineExpose({
    shippingMethod,
    shippingCity,
    shippingAddress,
    paymentInn,
    paymentKpp,
    customerFirstname,
    customerLastname,
    customerEmail,
    customerPhone,
    validateShippingForm,
    validateCustomerForm: validateCustomerFormWithAuth,
    getFormData: getFormDataWithCorrectPhone,
    validationErrors,
    fieldValidation,
    validatePaymentInnField,
    validatePaymentKppField,
    validateFirstnameField,
    validateLastnameField,
    validateEmailField,
    validatePhoneField,
    enableAuth,
    authState,
    sendCode,
    verifyCode,
    performAuthenticationIfNeeded,
    isCodeValid,
    verifyCodeWithoutAuth
})
</script>

<template>
    <div class="checkout-form">
        <div class="checkout-form__section">
            <div class="checkout-form__title">Доставка</div>
            <div class="checkout-form__content" id="shipping">
                <div class="checkout-form__option" :class="{ 'checkout-form__option--selected': isPickupSelected }" @click="handleShippingMethodChange('pickup.pickup')">
                    <div class="checkout-form__option-header">
                        <input id="pickup.pickup" class="checkout-form__radio" type="radio" name="shipping_method" value="pickup.pickup" :checked="isPickupSelected">
                        <label class="checkout-form__label" for="pickup.pickup">
                            <span class="checkout-form__option-title">Самовывоз</span><span class="checkout-form__option-cost"><span class="checkout-form__option-cost--free">Бесплатно</span></span>
                        </label>
                    </div>
                    <div class="checkout-form__option-description">
                        Ростов-на-Дону: ул. Менжинского 2M
                    </div>
                </div>

                <div class="checkout-form__option" :class="{ 'checkout-form__option--selected': isOtherShippingSelected }" @click="handleShippingMethodChange('othershipping.othershipping')">
                    <div class="checkout-form__option-header">
                        <input id="othershipping.othershipping" class="checkout-form__radio" type="radio" name="shipping_method" value="othershipping.othershipping" :checked="isOtherShippingSelected">
                        <label class="checkout-form__label" for="othershipping.othershipping">
                            <span class="checkout-form__option-title">Доставка до терминала транспортной компании</span><span class="checkout-form__option-cost">1 000 ₽</span>
                        </label>
                    </div>
                    <div class="checkout-form__option-fields" v-show="isOtherShippingSelected">
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasShippingCityValue }">
                            <input 
                                id="shipping_city" 
                                class="checkout-form__field-input checkout-form__field-input--shipping" 
                                :class="{ 'checkout-form__field-input--error': !fieldValidation.shippingCity }"
                                type="text" 
                                v-model="shippingCity" 
                                placeholder=" "
                                @blur="handleFieldBlur('shippingCity')"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="shipping_city">Ваш город</label>
                            <div v-if="validationErrors.shippingCity" class="checkout-form__field-error">
                                {{ validationErrors.shippingCity }}
                            </div>
                        </div>
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasShippingAddressValue }">
                            <input 
                                id="shipping_address" 
                                class="checkout-form__field-input checkout-form__field-input--shipping" 
                                :class="{ 'checkout-form__field-input--error': !fieldValidation.shippingAddress }"
                                type="text" 
                                v-model="shippingAddress" 
                                placeholder=" "
                                @blur="handleFieldBlur('shippingAddress')"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="shipping_address">Адрес доставки</label>
                            <div v-if="validationErrors.shippingAddress" class="checkout-form__field-error">
                                {{ validationErrors.shippingAddress }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="checkout-form__section">
            <div class="checkout-form__title">Оплата</div>
            <div class="checkout-form__content" id="payment">
                <div class="checkout-form__option checkout-form__option--selected">
                    <div class="checkout-form__option-header">
                        <input id="moneytransfer" type="radio" name="payment_method" value="moneytransfer" class="checkout-form__radio" :checked="true">
                        <label class="checkout-form__label" for="moneytransfer">
                            <span class="checkout-form__option-title">Безналичный расчет для юридических лиц</span>
                        </label>
                    </div>
                    <div class="checkout-form__option-description">
                        оплата для юридических лиц через расчетный счет
                    </div>
                    <div class="checkout-form__option-fields">
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasPaymentInnValue }">
                            <input 
                                id="payment_inn" 
                                class="checkout-form__field-input checkout-form__field-input--payment" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.paymentInn,
                                    'checkout-form__field-input--error': !fieldValidation.paymentInn
                                }"
                                data-lim="10-12" 
                                type="text" 
                                v-model="paymentInn" 
                                placeholder=" "
                                @input="handleInnInput"
                                @blur="handleFieldBlur('paymentInn')"
                                maxlength="14"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="payment_inn">ИНН</label>
                            <div v-if="validationErrors.paymentInn" class="checkout-form__field-error">
                                {{ validationErrors.paymentInn }}
                            </div>
                        </div>
                        <div id="payment-kpp-box" class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--hidden': !shouldShowKpp, 'checkout-form__field--has-value': hasPaymentKppValue }">
                            <input 
                                id="payment_kpp" 
                                class="checkout-form__field-input checkout-form__field-input--payment" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.paymentKpp,
                                    'checkout-form__field-input--error': !fieldValidation.paymentKpp
                                }"
                                data-lim="9" 
                                type="text" 
                                v-model="paymentKpp" 
                                placeholder=" "
                                @input="handleKppInput"
                                @blur="handleFieldBlur('paymentKpp')"
                                maxlength="9"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="payment_kpp">КПП</label>
                            <div v-if="validationErrors.paymentKpp" class="checkout-form__field-error">
                                {{ validationErrors.paymentKpp }}
                            </div>
                        </div>

                        <div class="checkout-form__info">
                            <p class="checkout-form__info-text">После завершения оформления заказа вам на почту придет подтверждение.</p>
                            <p class="checkout-form__info-text">Также с вами свяжется наш менеджер для уточнения информации по заказу.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="checkout-form__section">
            <div class="checkout-form__title">Ваши данные</div>
            <div class="checkout-form__content" id="customer">
                <!-- Checkbox для включения авторизации (только для неавторизованных) -->
                <div v-if="!isUserAuthenticated" class="checkout-form__auth-checkbox">
                    <label class="checkout-form__checkbox-label">
                        <input 
                            type="checkbox" 
                            v-model="enableAuth" 
                            class="checkout-form__checkbox"
                        >
                        <span class="checkout-form__checkbox-text">Авторизоваться при оформлении заказа</span>
                    </label>
                    <div class="checkout-form__checkbox-description">
                        При включении этой опции вы войдете в систему после подтверждения номера телефона
                    </div>
                </div>
                
                <!-- Информация для неавторизованных пользователей -->
                <div v-if="!isUserAuthenticated" class="checkout-form__phone-info">
                    <p class="checkout-form__phone-info-text">
                        Для оформления заказа необходимо подтвердить номер телефона через SMS-код
                    </p>
                </div>
                <div class="checkout-form__row">
                    <div class="checkout-form__column checkout-form__column--left">
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasCustomerFirstnameValue }">
                            <input 
                                id="firstname" 
                                class="checkout-form__field-input checkout-form__field-input--customer" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.customerFirstname,
                                    'checkout-form__field-input--error': !fieldValidation.customerFirstname
                                }"
                                type="text" 
                                v-model="customerFirstname" 
                                placeholder=" "
                                @blur="handleFieldBlur('customerFirstname')"
                                maxlength="50"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="firstname">Имя</label>
                            <div v-if="validationErrors.customerFirstname" class="checkout-form__field-error">
                                {{ validationErrors.customerFirstname }}
                            </div>
                        </div>
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasCustomerPhoneValue || (!isUserAuthenticated && shouldFloatPhoneLabel) }">
                            <div class="checkout-form__phone-container">
                                <input 
                                    id="telephone" 
                                    class="checkout-form__field-input checkout-form__field-input--phone checkout-form__field-input--customer" 
                                    :class="{ 
                                        'checkout-form__field-input--valid': isUserAuthenticated ? fieldValidation.customerPhone : (isPhoneValid && !authState.errors.phone && !getPhoneError),
                                        'checkout-form__field-input--error': isUserAuthenticated ? !fieldValidation.customerPhone : (authState.errors.phone || getPhoneError),
                                        'has-value': isUserAuthenticated ? hasCustomerPhoneValue : shouldFloatPhoneLabel
                                    }"
                                    type="text" 
                                    :value="currentPhoneValue"
                                    placeholder=" "
                                    @input="(e) => handlePhoneInputIntegrated((e.target as HTMLInputElement).value)"
                                    @keydown="handlePhoneKeydown"
                                    @focus="isUserAuthenticated ? null : setPhoneInputFocused(true)"
                                    @blur="isUserAuthenticated ? handleFieldBlur('customerPhone') : setPhoneInputFocused(false)"
                                    @paste="handlePhonePaste"
                                    :disabled="!isUserAuthenticated && authState.currentStep === 'code'"
                                    maxlength="18"
                                >
                                <button
                                    v-if="shouldShowSendCodeButton"
                                    type="button"
                                    class="checkout-form__send-code-btn"
                                    :disabled="authState.isLoading || !isPhoneValid || authState.isBlocked"
                                    @click="sendCode"
                                >
                                    {{ submitButtonText }}
                                </button>
                                <button
                                    v-if="shouldShowChangePhoneButton"
                                    type="button"
                                    class="checkout-form__change-phone-btn"
                                    @click="backToPhone"
                                >
                                    Изменить телефон
                                </button>
                            </div>
                            <label class="checkout-form__field-label checkout-form__field-label--floating" 
                                   :class="{ floated: isUserAuthenticated ? hasCustomerPhoneValue : shouldFloatPhoneLabel }"
                                   for="telephone">Телефон</label>
                            <div v-if="!isUserAuthenticated && (authState.errors.phone || getPhoneError || (authState.isBlocked && authState.blockTimeLeft > 0))" class="checkout-form__field-error">
                                <span v-if="!authState.isBlocked">{{ authState.errors.phone || getPhoneError }}</span>
                                <div v-if="authState.isBlocked && authState.blockTimeLeft > 0" class="block-timer">
                                    Слишком много попыток. Повторите через {{ formatTime(authState.blockTimeLeft) }}
                                </div>
                            </div>
                            <div v-else-if="isUserAuthenticated && validationErrors.customerPhone" class="checkout-form__field-error">
                                {{ validationErrors.customerPhone }}
                            </div>
                        </div>
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasCustomerEmailValue }">
                            <input 
                                id="email" 
                                class="checkout-form__field-input checkout-form__field-input--customer" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.customerEmail,
                                    'checkout-form__field-input--error': !fieldValidation.customerEmail
                                }"
                                type="email" 
                                v-model="customerEmail" 
                                placeholder=" "
                                @blur="handleFieldBlur('customerEmail')"
                                maxlength="254"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="email">Адрес электронной почты</label>
                            <div v-if="validationErrors.customerEmail" class="checkout-form__field-error">
                                {{ validationErrors.customerEmail }}
                            </div>
                        </div>
                    </div>
                    <div class="checkout-form__column checkout-form__column--right">
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasCustomerLastnameValue }">
                            <input 
                                id="lastname" 
                                class="checkout-form__field-input checkout-form__field-input--customer" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.customerLastname,
                                    'checkout-form__field-input--error': !fieldValidation.customerLastname
                                }"
                                type="text" 
                                v-model="customerLastname" 
                                placeholder=" "
                                @blur="handleFieldBlur('customerLastname')"
                                maxlength="50"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="lastname">Фамилия</label>
                            <div v-if="validationErrors.customerLastname" class="checkout-form__field-error">
                                {{ validationErrors.customerLastname }}
                            </div>
                        </div>
                        
                        <!-- Поля ввода кода подтверждения - теперь в правой колонке -->
                        <div v-if="shouldShowCodeInput" class="checkout-form__field checkout-form__field--code">
                            <p class="checkout-form__code-title">
                                Введите код подтверждения из СМС
                            </p>
                            <div class="checkout-form__code-container">
                                <input
                                    v-for="(digit, index) in authState.code"
                                    :key="index"
                                    type="text"
                                    :value="digit"
                                    :class="['checkout-form__code-input', `checkout-form__code-input-${index}`, { 'checkout-form__code-input--error': authState.errors.code }]"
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
                            </div>
                            <div class="checkout-form__resend-container">
                                <button
                                    type="button"
                                    class="checkout-form__resend-btn"
                                    :disabled="!authState.canResend || authState.isResending"
                                    @click="resendCode"
                                >
                                    {{ authState.isResending ? "Отправляем..." : "Отправить повторно" }}
                                </button>
                                <div v-if="!authState.canResend" class="checkout-form__timer">
                                    через {{ formatTime(authState.timeLeft) }} секунд
                                </div>
                            </div>
                            <div v-if="authState.errors.code" class="checkout-form__field-error">
                                {{ authState.errors.code }}
                            </div>
                            <div v-if="authState.successMessage" class="checkout-form__success-message">
                                {{ authState.successMessage }}
                            </div>
                            <div v-if="showCodeMessage" class="checkout-form__code-entered-message">
                                {{ codeEnteredMessage }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Стили для checkbox авторизации */
.checkout-form__auth-checkbox {
    margin-bottom: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.checkout-form__checkbox-label {
    display: flex;
    align-items: flex-start;
    cursor: pointer;
    font-size: 14px;
    line-height: 1.4;
}

.checkout-form__checkbox {
    margin-right: 10px;
    margin-top: 2px;
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.checkout-form__checkbox-text {
    font-weight: 500;
    color: #333;
}

.checkout-form__checkbox-description {
    margin-top: 8px;
    font-size: 12px;
    color: #666;
    line-height: 1.4;
}

/* Стили для информационного блока */
.checkout-form__phone-info {
    margin-bottom: 15px;
    padding: 12px;
    background: #e3f2fd;
    border-radius: 6px;
    border-left: 4px solid #2196f3;
}

.checkout-form__phone-info-text {
    margin: 0;
    font-size: 13px;
    color: #1565c0;
    line-height: 1.4;
}

/* Стили для контейнера телефона с кнопками */
.checkout-form__phone-container {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
}

.checkout-form__phone-container input {
    flex: 1;
}

.checkout-form__send-code-btn {
    background: #0095d8;
    color: white;
    border: none;
    border-radius: 4px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
    min-width: 100px;
    height: 40px;
    transition: background-color 0.2s ease;
}

.checkout-form__send-code-btn:hover:not(:disabled) {
    background: #007ad6;
}

.checkout-form__send-code-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.checkout-form__change-phone-btn {
    background: none;
    color: #777;
    border: none;
    border-bottom: 1px dotted #777;
    padding: 0;
    font-size: 12px;
    cursor: pointer;
    white-space: nowrap;
    height: 20px;
}

.checkout-form__change-phone-btn:hover {
    color: #007ad6;
    border-bottom-color: #007ad6;
}

/* Стили для полей ввода кода */
.checkout-form__field--code {
    margin-top: 15px;
}

.checkout-form__code-title {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 15px;
    color: #333;
    text-align: center;
}

.checkout-form__code-container {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-bottom: 15px;
}

.checkout-form__code-input {
    width: 45px;
    height: 45px;
    text-align: center;
    font-size: 18px;
    font-weight: 600;
    border: 2px solid #d0d0d0;
    border-radius: 6px;
    background: white;
    transition: border-color 0.2s ease;
}

.checkout-form__code-input:focus {
    outline: none;
    border-color: #0095d8;
    box-shadow: 0 0 0 3px rgba(0, 149, 216, 0.1);
}

.checkout-form__code-input--error {
    border-color: #dc3545;
}

.checkout-form__resend-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.checkout-form__resend-btn {
    background: none;
    color: #777;
    border: none;
    border-bottom: 1px dotted #777;
    padding: 0;
    font-size: 14px;
    cursor: pointer;
    white-space: nowrap;
}

.checkout-form__resend-btn:hover:not(:disabled) {
    color: #007ad6;
    border-bottom-color: #007ad6;
}

.checkout-form__resend-btn:disabled {
    color: #ccc;
    cursor: not-allowed;
    border-bottom-color: #ccc;
}

.checkout-form__timer {
    font-size: 12px;
    color: #777;
    margin-top: 4px;
}

.checkout-form__success-message {
    color: #28a745;
    font-size: 14px;
    margin-top: 8px;
}

.checkout-form__code-entered-message {
    color: #28a745;
    font-size: 14px;
    margin-top: 8px;
    padding: 8px 12px;
    background: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 4px;
    animation: fadeInOut 3s ease-in-out;
}
 
@keyframes fadeInOut {
    0% { opacity: 0; transform: translateY(-10px); }
    10% { opacity: 1; transform: translateY(0); }
    90% { opacity: 1; transform: translateY(0); }
    100% { opacity: 0; transform: translateY(-10px); }
}

.block-timer {
    font-size: 14px;
    color: #ff6b6b;
    font-weight: 600;
    margin-top: 4px;
    padding: 8px 12px;
    background: #fff5f5;
    border-radius: 4px;
}

/* Адаптация floating label для режима авторизации */
.checkout-form__field-label.floated {
    top: 0;
    transform: translateY(-50%);
    font-size: 12px;
    background: white;
    padding: 0 4px;
    color: #777;
    font-weight: 500;
}

.checkout-form__field-input.has-value + .checkout-form__field-label {
    top: 0;
    transform: translateY(-50%);
    font-size: 12px;
    background: white;
    padding: 0 4px;
    color: #777;
    font-weight: 500;
}
</style>

