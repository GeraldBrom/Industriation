import { ref, computed, watch, onMounted } from 'vue'
import { ValidationDomainService } from '../domain/services/ValidationDomainService.ts'
import { ShippingDomainService } from '../domain/services/ShippingDomainService.ts'
import type { 
  CheckoutFormData, 
  ValidationErrors, 
  FieldValidationState, 
  ValidationResult 
} from '../domain/entities/CheckoutFormData.ts'

interface CheckoutFormEmits {
  (e: 'shippingDataChange', data: { method: string; city: string; address: string }): void
}

/**
 * Композабл для управления логикой формы оформления заказа
 */
export function useCheckoutForm(emit: CheckoutFormEmits) {
  // Состояние формы
  const shippingMethod = ref('pickup.pickup')
  const shippingCity = ref('')
  const shippingAddress = ref('')
  const paymentInn = ref('')
  const paymentKpp = ref('')
  const customerFirstname = ref('')
  const customerLastname = ref('')
  const customerEmail = ref('')
  const customerPhone = ref('')

  // Состояния ошибок валидации
  const validationErrors = ref<ValidationErrors>({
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
  const fieldValidation = ref<FieldValidationState>({
    shippingCity: true,
    shippingAddress: true,
    paymentInn: true,
    paymentKpp: true,
    customerFirstname: true,
    customerLastname: true,
    customerEmail: true,
    customerPhone: true
  })

  // Вычисляемые свойства
  const isPickupSelected = computed(() => shippingMethod.value === 'pickup.pickup')
  const isOtherShippingSelected = computed(() => shippingMethod.value === 'othershipping.othershipping')
  const shouldShowKpp = computed(() => paymentInn.value.replace(/\D/g, '').length >= 10)

  // Вычисляемые свойства для отслеживания заполненности полей
  const hasShippingCityValue = computed(() => shippingCity.value.trim().length > 0)
  const hasShippingAddressValue = computed(() => shippingAddress.value.trim().length > 0)
  const hasPaymentInnValue = computed(() => paymentInn.value.trim().length > 0)
  const hasPaymentKppValue = computed(() => paymentKpp.value.trim().length > 0)
  const hasCustomerFirstnameValue = computed(() => customerFirstname.value.trim().length > 0)
  const hasCustomerLastnameValue = computed(() => customerLastname.value.trim().length > 0)
  const hasCustomerEmailValue = computed(() => customerEmail.value.trim().length > 0)
  const hasCustomerPhoneValue = computed(() => customerPhone.value.trim().length > 0)

  // Функции валидации отдельных полей
  const validateShippingCityField = (): ValidationResult => {
    if (!isOtherShippingSelected.value) {
      validationErrors.value.shippingCity = ''
      fieldValidation.value.shippingCity = true
      return { valid: true }
    }
    
    const result = ValidationDomainService.validateRequired(shippingCity.value, 'Город доставки')
    validationErrors.value.shippingCity = result.message
    fieldValidation.value.shippingCity = result.valid
    return result
  }

  const validateShippingAddressField = (): ValidationResult => {
    if (!isOtherShippingSelected.value) {
      validationErrors.value.shippingAddress = ''
      fieldValidation.value.shippingAddress = true
      return { valid: true }
    }
    
    const result = ValidationDomainService.validateRequired(shippingAddress.value, 'Адрес доставки')
    validationErrors.value.shippingAddress = result.message
    fieldValidation.value.shippingAddress = result.valid
    return result
  }

  const validatePaymentInnField = (): ValidationResult => {
    const result = ValidationDomainService.validateINN(paymentInn.value)
    validationErrors.value.paymentInn = result.message
    fieldValidation.value.paymentInn = result.valid
    return result
  }

  const validatePaymentKppField = (): ValidationResult => {
    const result = ValidationDomainService.validateKPP(paymentKpp.value, paymentInn.value)
    validationErrors.value.paymentKpp = result.message
    fieldValidation.value.paymentKpp = result.valid
    return result
  }

  const validateFirstnameField = (): ValidationResult => {
    const result = ValidationDomainService.validateRequired(customerFirstname.value, 'Имя')
    validationErrors.value.customerFirstname = result.message
    fieldValidation.value.customerFirstname = result.valid
    return result
  }

  const validateLastnameField = (): ValidationResult => {
    const result = ValidationDomainService.validateRequired(customerLastname.value, 'Фамилия')
    validationErrors.value.customerLastname = result.message
    fieldValidation.value.customerLastname = result.valid
    return result
  }

  const validateEmailField = (): ValidationResult => {
    const result = ValidationDomainService.validateEmail(customerEmail.value)
    validationErrors.value.customerEmail = result.message
    fieldValidation.value.customerEmail = result.valid
    return result
  }

  const validatePhoneField = (): ValidationResult => {
    const result = ValidationDomainService.validatePhone(customerPhone.value)
    validationErrors.value.customerPhone = result.message
    fieldValidation.value.customerPhone = result.valid
    return result
  }

  // Методы для валидации групп полей
  const validateShippingForm = (): ValidationResult => {
    const cityResult = validateShippingCityField()
    const addressResult = validateShippingAddressField()
    
    if (!cityResult.valid) return cityResult
    if (!addressResult.valid) return addressResult
    
    return { valid: true }
  }

  const validateCustomerForm = (): ValidationResult => {
    const firstnameResult = validateFirstnameField()
    const lastnameResult = validateLastnameField()
    const emailResult = validateEmailField()
    const phoneResult = validatePhoneField()
    const innResult = validatePaymentInnField()
    const kppResult = validatePaymentKppField()
    
    if (!firstnameResult.valid) return firstnameResult
    if (!lastnameResult.valid) return lastnameResult
    if (!emailResult.valid) return emailResult
    if (!phoneResult.valid) return phoneResult
    if (!innResult.valid) return innResult
    if (!kppResult.valid) return kppResult
    
    return { valid: true }
  }

  // Получение данных формы
  const getFormData = (): CheckoutFormData => {
    return {
      customer: {
        firstname: customerFirstname.value.trim(),
        lastname: customerLastname.value.trim(),
        email: customerEmail.value.trim(),
        phone: customerPhone.value.replace(/\D/g, ''), // Очищаем от всех символов кроме цифр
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

  // Обработчики событий
  const handleShippingMethodChange = (method: string) => {
    shippingMethod.value = method
    emitShippingDataChange()
  }

  const emitShippingDataChange = () => {
    emit('shippingDataChange', {
      method: shippingMethod.value,
      city: shippingCity.value,
      address: shippingAddress.value
    })
  }

  // Обработчики ввода с форматированием
  const handlePhoneInput = (event: Event) => {
    const input = event.target as HTMLInputElement
    customerPhone.value = ValidationDomainService.formatPhone(input.value)
  }

  const handleInnInput = (event: Event) => {
    const input = event.target as HTMLInputElement
    paymentInn.value = ValidationDomainService.formatINN(input.value)
  }

  const handleKppInput = (event: Event) => {
    const input = event.target as HTMLInputElement
    paymentKpp.value = ValidationDomainService.formatKPP(input.value)
  }

  // Обработчик потери фокуса
  const handleFieldBlur = (fieldName: keyof ValidationErrors) => {
    switch (fieldName) {
      case 'shippingCity':
        validateShippingCityField()
        break
      case 'shippingAddress':
        validateShippingAddressField()
        break
      case 'paymentInn':
        validatePaymentInnField()
        break
      case 'paymentKpp':
        validatePaymentKppField()
        break
      case 'customerFirstname':
        validateFirstnameField()
        break
      case 'customerLastname':
        validateLastnameField()
        break
      case 'customerEmail':
        validateEmailField()
        break
      case 'customerPhone':
        validatePhoneField()
        break
    }
  }

  // Watchers
  watch([shippingCity, shippingAddress], () => {
    emitShippingDataChange()
  })

  // Инициализация
  const initialize = () => {
    emitShippingDataChange()
  }

  return {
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
    
    // Individual field validators (for expose)
    validatePaymentInnField,
    validatePaymentKppField,
    validateFirstnameField,
    validateLastnameField,
    validateEmailField,
    validatePhoneField
  }
}
