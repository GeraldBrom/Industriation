<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'

// Определяем события для передачи данных родительскому компоненту
interface Emits {
    (e: 'shippingDataChange', data: { method: string; city: string; address: string }): void;
}

const emit = defineEmits<Emits>();

// Состояние формы
const shippingMethod = ref('pickup.pickup')
const shippingCity = ref('')
const shippingAddress = ref('')

// Состояние платежных данных
const paymentInn = ref('')
const paymentKpp = ref('')

// Данные клиента
const customerFirstname = ref('')
const customerLastname = ref('')
const customerEmail = ref('')
const customerPhone = ref('')

// Типы для состояний валидации
type ValidationErrorsType = {
    shippingCity: string;
    shippingAddress: string;
    paymentInn: string;
    paymentKpp: string;
    customerFirstname: string;
    customerLastname: string;
    customerEmail: string;
    customerPhone: string;
}

type FieldValidationType = {
    shippingCity: boolean;
    shippingAddress: boolean;
    paymentInn: boolean;
    paymentKpp: boolean;
    customerFirstname: boolean;
    customerLastname: boolean;
    customerEmail: boolean;
    customerPhone: boolean;
}

// Состояния ошибок валидации
const validationErrors = ref<ValidationErrorsType>({
    shippingCity: '',
    shippingAddress: '',
    paymentInn: '',
    paymentKpp: '',
    customerFirstname: '',
    customerLastname: '',
    customerEmail: '',
    customerPhone: ''
})

// Состояния валидности полей
const fieldValidation = ref<FieldValidationType>({
    shippingCity: true,
    shippingAddress: true,
    paymentInn: true,
    paymentKpp: true,
    customerFirstname: true,
    customerLastname: true,
    customerEmail: true,
    customerPhone: true
})

// Вычисляемые свойства для определения выбранного метода доставки
const isPickupSelected = computed(() => shippingMethod.value === 'pickup.pickup')
const isOtherShippingSelected = computed(() => shippingMethod.value === 'othershipping.othershipping')

// Показать поле КПП для юридических лиц (ИНН от 10 цифр)
const shouldShowKpp = computed(() => paymentInn.value.replace(/\D/g, '').length >= 10)

// Обработчики событий
const handleShippingMethodChange = (method: string) => {
    shippingMethod.value = method
    // Эмитим событие изменения данных доставки
    emitShippingDataChange()
}

// Функция для эмиссии данных доставки
const emitShippingDataChange = () => {
    emit('shippingDataChange', {
        method: shippingMethod.value,
        city: shippingCity.value,
        address: shippingAddress.value
    })
}

// Добавляем watchers для автоматической эмиссии при изменении полей
// Следим за изменениями полей доставки
watch([shippingCity, shippingAddress], () => {
    emitShippingDataChange()
})

// Простые функции валидации
const validateRequired = (value: string, fieldName: string) => {
    if (!value.trim()) {
        return { valid: false, message: `${fieldName} обязательно для заполнения` }
    }
    return { valid: true, message: '' }
}

const validateEmail = (email: string) => {
    if (!email.trim()) {
        return { valid: false, message: 'Email обязателен для заполнения' }
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(email)) {
        return { valid: false, message: 'Введите корректный email' }
    }
    return { valid: true, message: '' }
}

const validatePhone = (phone: string) => {
    if (!phone.trim()) {
        return { valid: false, message: 'Телефон обязателен для заполнения' }
    }
    const cleanPhone = phone.replace(/\D/g, '')
    if (cleanPhone.length < 10) {
        return { valid: false, message: 'Введите корректный номер телефона' }
    }
    return { valid: true, message: '' }
}

const validateINN = (inn: string) => {
    if (!inn.trim()) {
        return { valid: false, message: 'ИНН обязателен для заполнения' }
    }
    const cleanInn = inn.replace(/\D/g, '')
    if (cleanInn.length !== 10 && cleanInn.length !== 12) {
        return { valid: false, message: 'ИНН должен содержать 10 или 12 цифр' }
    }
    return { valid: true, message: '' }
}

const validateKPP = (kpp: string) => {
    const cleanInn = paymentInn.value.replace(/\D/g, '')
    if (cleanInn.length !== 10) {
        return { valid: true, message: '' } // КПП не нужен для ИП
    }
    
    if (!kpp.trim()) {
        return { valid: false, message: 'КПП обязателен для юридических лиц' }
    }
    const cleanKpp = kpp.replace(/\D/g, '')
    if (cleanKpp.length !== 9) {
        return { valid: false, message: 'КПП должен содержать 9 цифр' }
    }
    return { valid: true, message: '' }
}

// Функции валидации отдельных полей
const validateShippingCityField = () => {
    if (!isOtherShippingSelected.value) {
        validationErrors.value.shippingCity = '';
        fieldValidation.value.shippingCity = true;
        return { valid: true };
    }
    
    const result = validateRequired(shippingCity.value, 'Город доставки');
    validationErrors.value.shippingCity = result.message;
    fieldValidation.value.shippingCity = result.valid;
    return result;
}

const validateShippingAddressField = () => {
    if (!isOtherShippingSelected.value) {
        validationErrors.value.shippingAddress = '';
        fieldValidation.value.shippingAddress = true;
        return { valid: true };
    }
    
    const result = validateRequired(shippingAddress.value, 'Адрес доставки');
    validationErrors.value.shippingAddress = result.message;
    fieldValidation.value.shippingAddress = result.valid;
    return result;
}

const validatePaymentInnField = () => {
    const result = validateINN(paymentInn.value);
    validationErrors.value.paymentInn = result.message;
    fieldValidation.value.paymentInn = result.valid;
    return result;
}

const validatePaymentKppField = () => {
    const result = validateKPP(paymentKpp.value);
    validationErrors.value.paymentKpp = result.message;
    fieldValidation.value.paymentKpp = result.valid;
    return result;
}

const validateFirstnameField = () => {
    const result = validateRequired(customerFirstname.value, 'Имя');
    validationErrors.value.customerFirstname = result.message;
    fieldValidation.value.customerFirstname = result.valid;
    return result;
}

const validateLastnameField = () => {
    const result = validateRequired(customerLastname.value, 'Фамилия');
    validationErrors.value.customerLastname = result.message;
    fieldValidation.value.customerLastname = result.valid;
    return result;
}

const validateEmailField = () => {
    const result = validateEmail(customerEmail.value);
    validationErrors.value.customerEmail = result.message;
    fieldValidation.value.customerEmail = result.valid;
    return result;
}

const validatePhoneField = () => {
    const result = validatePhone(customerPhone.value);
    validationErrors.value.customerPhone = result.message;
    fieldValidation.value.customerPhone = result.valid;
    return result;
}

// Методы для валидации
const validateShippingForm = () => {
    const cityResult = validateShippingCityField();
    const addressResult = validateShippingAddressField();
    
    if (!cityResult.valid) return cityResult;
    if (!addressResult.valid) return addressResult;
    
    return { valid: true };
}

const validateCustomerForm = () => {
    const firstnameResult = validateFirstnameField();
    const lastnameResult = validateLastnameField();
    const emailResult = validateEmailField();
    const phoneResult = validatePhoneField();
    const innResult = validatePaymentInnField();
    const kppResult = validatePaymentKppField();
    
    if (!firstnameResult.valid) return firstnameResult;
    if (!lastnameResult.valid) return lastnameResult;
    if (!emailResult.valid) return emailResult;
    if (!phoneResult.valid) return phoneResult;
    if (!innResult.valid) return innResult;
    if (!kppResult.valid) return kppResult;
    
    return { valid: true };
}

const getFormData = () => {
    return {
        customer: {
            firstname: customerFirstname.value.trim(),
            lastname: customerLastname.value.trim(),
            email: customerEmail.value.trim(),
            phone: customerPhone.value.trim(),
        },
        shipping: {
            method: shippingMethod.value,
            city: shippingCity.value.trim(),
            address: shippingAddress.value.trim(),
        },
        payment: {
            inn: paymentInn.value.trim(),
            kpp: paymentKpp.value.trim(),
        }
    }
}

// Обработчики ввода с масками
const handlePhoneInput = (event: Event) => {
    const input = event.target as HTMLInputElement;
    let value = input.value.replace(/\D/g, '');
    
    if (value.length > 0) {
        if (value.startsWith('8')) {
            value = '7' + value.slice(1);
        }
        if (!value.startsWith('7')) {
            value = '7' + value;
        }
    }
    
    let formattedValue = '';
    if (value.length > 0) {
        formattedValue = '+7';
        if (value.length > 1) {
            formattedValue += ' (' + value.slice(1, 4);
            if (value.length > 4) {
                formattedValue += ') ' + value.slice(4, 7);
                if (value.length > 7) {
                    formattedValue += '-' + value.slice(7, 9);
                    if (value.length > 9) {
                        formattedValue += '-' + value.slice(9, 11);
                    }
                }
            }
        }
    }
    
    customerPhone.value = formattedValue;
}

const handleInnInput = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const value = input.value;
    // Ограничиваем только цифрами и пробелами для ИНН
    const cleanValue = value.replace(/[^\d\s]/g, '');
    paymentInn.value = cleanValue;
}

const handleKppInput = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const value = input.value;
    // Ограничиваем только цифрами для КПП
    const cleanValue = value.replace(/\D/g, '').substring(0, 9);
    paymentKpp.value = cleanValue;
}

// Обработчики фокуса для полей (валидация при потере фокуса)
const handleFieldBlur = (fieldName: keyof ValidationErrorsType) => {
    switch (fieldName) {
        case 'shippingCity':
            validateShippingCityField();
            break;
        case 'shippingAddress':
            validateShippingAddressField();
            break;
        case 'paymentInn':
            validatePaymentInnField();
            break;
        case 'paymentKpp':
            validatePaymentKppField();
            break;
        case 'customerFirstname':
            validateFirstnameField();
            break;
        case 'customerLastname':
            validateLastnameField();
            break;
        case 'customerEmail':
            validateEmailField();
            break;
        case 'customerPhone':
            validatePhoneField();
            break;
    }
}

// Инициализируем данные доставки при монтировании компонента
onMounted(() => {
    emitShippingDataChange()
})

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
    validateCustomerForm,
    getFormData,
    validationErrors,
    fieldValidation,
    validatePaymentInnField,
    validatePaymentKppField,
    validateFirstnameField,
    validateLastnameField,
    validateEmailField,
    validatePhoneField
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
                        <div class="checkout-form__field">
                            <input 
                                id="shipping_city" 
                                class="checkout-form__field-input checkout-form__field-input--shipping" 
                                :class="{ 'checkout-form__field-input--error': !fieldValidation.shippingCity }"
                                type="text" 
                                v-model="shippingCity" 
                                placeholder="Ваш город"
                                @blur="handleFieldBlur('shippingCity')"
                            >
                            <div v-if="validationErrors.shippingCity" class="checkout-form__field-error">
                                {{ validationErrors.shippingCity }}
                            </div>
                        </div>
                        <div class="checkout-form__field">
                            <input 
                                id="shipping_address" 
                                class="checkout-form__field-input checkout-form__field-input--shipping" 
                                :class="{ 'checkout-form__field-input--error': !fieldValidation.shippingAddress }"
                                type="text" 
                                v-model="shippingAddress" 
                                placeholder="Адрес доставки"
                                @blur="handleFieldBlur('shippingAddress')"
                            >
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
                        <div class="checkout-form__field checkout-form__field--floating">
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
                        <div id="payment-kpp-box" class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--hidden': !shouldShowKpp }">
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
                <div class="checkout-form__row">
                    <div class="checkout-form__column checkout-form__column--left">
                        <div class="checkout-form__field checkout-form__field--floating">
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
                        <div class="checkout-form__field checkout-form__field--floating">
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
                    </div>
                    <div class="checkout-form__column checkout-form__column--right">
                        <div class="checkout-form__field checkout-form__field--floating">
                            <input 
                                id="telephone" 
                                class="checkout-form__field-input checkout-form__field-input--phone checkout-form__field-input--customer" 
                                :class="{ 
                                    'checkout-form__field-input--valid': fieldValidation.customerPhone,
                                    'checkout-form__field-input--error': !fieldValidation.customerPhone
                                }"
                                type="text" 
                                v-model="customerPhone" 
                                placeholder=" "
                                @input="handlePhoneInput"
                                @blur="handleFieldBlur('customerPhone')"
                                maxlength="18"
                            >
                            <label class="checkout-form__field-label checkout-form__field-label--floating" for="telephone">Телефон</label>
                            <div v-if="validationErrors.customerPhone" class="checkout-form__field-error">
                                {{ validationErrors.customerPhone }}
                            </div>
                        </div>
                        <div class="checkout-form__field checkout-form__field--floating">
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
                </div>
            </div>
        </div>
    </div>
</template>


