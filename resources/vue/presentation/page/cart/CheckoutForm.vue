<script setup lang="ts">
import { onMounted } from 'vue'
import { useCheckoutForm } from '../../../composables/useCheckoutForm.ts'

// Определяем события для передачи данных родительскому компоненту
interface Emits {
    (e: 'shippingDataChange', data: { method: string; city: string; address: string }): void;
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



// Инициализируем данные доставки при монтировании компонента
onMounted(() => {
    initialize()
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
                    </div>
                    <div class="checkout-form__column checkout-form__column--right">
                        <div class="checkout-form__field checkout-form__field--floating" :class="{ 'checkout-form__field--has-value': hasCustomerPhoneValue }">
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
                </div>
            </div>
        </div>
    </div>
</template>


