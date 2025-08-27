import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/authStore'
import type { AuthMode, AuthState } from '../domain/models/AuthStateModel'

export function useAuthentication(mode: AuthMode = 'login') {
  const authStore = useAuthStore()
  
  const state = ref<AuthState>({
    isOpen: false,
    currentStep: 'phone',
    phone: '',
    code: ['', '', '', ''],
    isLoading: false,
    isResending: false,
    canResend: false,
    timeLeft: 0,
    blockTimeLeft: 0,
    isBlocked: false,
    isPhoneFocused: false,
    mode,
    errors: {
      phone: '',
      code: ''
    },
    successMessage: ''
  })
  
  let resendTimer: NodeJS.Timeout | null = null
  let blockTimer: NodeJS.Timeout | null = null
  
  // Computed properties
  const isPhoneValid = computed(() => {
    const cleanPhone = state.value.phone.replace(/\D/g, '')
    return cleanPhone.length === 11 && cleanPhone.startsWith('7')
  })
  
  const getPhoneError = computed(() => {
    if (!state.value.phone) return ''
    const cleanPhone = state.value.phone.replace(/\D/g, '')
    if (cleanPhone.length > 0 && cleanPhone.length < 11) {
      return 'Введите полный номер телефона'
    }
    if (cleanPhone.length === 11 && !cleanPhone.startsWith('7')) {
      return 'Номер должен начинаться с +7'
    }
    return ''
  })
  
  const shouldFloatLabel = computed(() => {
    return state.value.phone.length > 0 || state.value.isPhoneFocused
  })
  
  // Methods
  const openModal = () => {
    state.value.isOpen = true
    state.value.currentStep = 'phone'
    clearErrors()
    resetForm()
  }
  
  const closeModal = () => {
    state.value.isOpen = false
    clearTimers()
  }
  
  const resetForm = () => {
    state.value.phone = ''
    state.value.code = ['', '', '', '']
    state.value.isPhoneFocused = false
    state.value.isLoading = false
    state.value.isResending = false
    state.value.canResend = false
    state.value.timeLeft = 0
    state.value.isBlocked = false
    state.value.blockTimeLeft = 0
  }
  
  const clearErrors = () => {
    state.value.errors.phone = ''
    state.value.errors.code = ''
    state.value.successMessage = ''
  }
  
  const clearTimers = () => {
    if (resendTimer) {
      clearInterval(resendTimer)
      resendTimer = null
    }
    if (blockTimer) {
      clearInterval(blockTimer)
      blockTimer = null
    }
  }
  
  const handlePhoneInput = (value: string) => {
    clearErrors()
    
    // Убираем все нецифровые символы
    let cleanValue = value.replace(/\D/g, '')
    
    // Заменяем 8 на 7 в начале
    if (cleanValue.startsWith('8')) {
      cleanValue = '7' + cleanValue.substring(1)
    }
    
    // Если номер не начинается с 7, добавляем 7
    if (cleanValue.length > 0 && !cleanValue.startsWith('7')) {
      cleanValue = '7' + cleanValue
    }
    
    // Ограничиваем длину до 11 цифр
    if (cleanValue.length > 11) {
      cleanValue = cleanValue.substring(0, 11)
    }
    
    // Форматируем номер
    if (cleanValue.length === 0) {
      state.value.phone = ''
    } else if (cleanValue.startsWith('7')) {
      let formatted = '+7'
      if (cleanValue.length > 1) {
        formatted += ' (' + cleanValue.substring(1, 4)
        if (cleanValue.length > 4) {
          formatted += ') ' + cleanValue.substring(4, 7)
          if (cleanValue.length > 7) {
            formatted += '-' + cleanValue.substring(7, 9)
            if (cleanValue.length > 9) {
              formatted += '-' + cleanValue.substring(9, 11)
            }
          }
        }
      }
      state.value.phone = formatted
    }
  }
  
  const handleCodeInput = (index: number, value: string) => {
    clearErrors()
    const digit = value.replace(/\D/g, '')
    state.value.code[index] = digit
    
    // Проверяем, заполнены ли все 4 поля
    const isCodeComplete = state.value.code.every(d => d !== '') && state.value.code.join('').length === 4
    
    if (isCodeComplete && !state.value.isLoading) {
      // Небольшая задержка для лучшего UX
      setTimeout(() => {
        verifyCode()
      }, 300)
    }
  }
  
  const handleCodePaste = (index: number, pastedText: string) => {
    clearErrors()
    const digits = pastedText.replace(/\D/g, '').split('')
    for (let i = 0; i < 4 && i < digits.length; i++) {
      if (index + i < 4) {
        state.value.code[index + i] = digits[i]
      }
    }
    
    // Проверяем, заполнены ли все 4 поля после вставки
    const isCodeComplete = state.value.code.every(d => d !== '') && state.value.code.join('').length === 4
    
    if (isCodeComplete && !state.value.isLoading) {
      // Небольшая задержка для лучшего UX
      setTimeout(() => {
        verifyCode()
      }, 500)
    }
  }
  
  const sendCode = async () => {
    if (!isPhoneValid.value || state.value.isLoading || state.value.isBlocked) return
    
    const cleanPhone = state.value.phone.replace(/\D/g, '')
    
    state.value.isLoading = true
    clearErrors()
    
    const success = await authStore.sendCode(cleanPhone)
    
    if (success) {
      state.value.currentStep = 'code'
      startResendTimer()
      // Автоматически фокусируемся на первом поле ввода кода
      setTimeout(() => focusCodeInput(0), 100)
    } else {
      state.value.errors.phone = authStore.error || 'Ошибка отправки кода'
    }
    
    state.value.isLoading = false
  }
  
  const verifyCode = async () => {
    const code = state.value.code.join('')
    if (code.length < 4 || state.value.isLoading) return
    
    const cleanPhone = state.value.phone.replace(/\D/g, '')
    
    state.value.isLoading = true
    clearErrors()
    
    if (state.value.mode === 'registration') {
      // Режим регистрации - только подтверждение номера без авторизации
      const success = await authStore.verifyPhoneForRegistration(cleanPhone, code)
      
      if (success) {
        state.value.successMessage = 'Номер телефона подтвержден!'
        
        setTimeout(() => {
          closeModal()
          // Отправляем событие о подтверждении номера для продолжения оформления заказа
          const event = new CustomEvent('phoneConfirmed', {
            detail: { 
              mode: 'registration',
              phone: cleanPhone,
              confirmed: true
            }
          })
          document.dispatchEvent(event)
        }, 1500)
      } else {
        state.value.errors.code = authStore.error || 'Ошибка подтверждения номера'
      }
    } else {
      // Обычный режим авторизации
      const success = await authStore.login(cleanPhone, code)
      
      if (success) {
        state.value.successMessage = 'Успешная авторизация!'
        
        setTimeout(() => {
          closeModal()
          // Перезагружаем страницу для обновления серверного состояния
          window.location.reload()
        }, 2000)
      } else {
        state.value.errors.code = authStore.error || 'Ошибка авторизации'
      }
    }
    
    state.value.isLoading = false
  }
  
  const resendCode = async () => {
    if (!state.value.canResend || state.value.isResending) return
    
    state.value.isResending = true
    state.value.code = ['', '', '', '']
    clearErrors()
    
    try {
      await sendCode()
    } finally {
      state.value.isResending = false
    }
  }
  
  const backToPhone = () => {
    state.value.currentStep = 'phone'
    state.value.code = ['', '', '', '']
    clearErrors()
    clearTimers()
  }
  
  const startResendTimer = () => {
    state.value.canResend = false
    state.value.timeLeft = 60 // 60 секунд
    
    resendTimer = setInterval(() => {
      state.value.timeLeft--
      if (state.value.timeLeft <= 0) {
        state.value.canResend = true
        if (resendTimer) {
          clearInterval(resendTimer)
          resendTimer = null
        }
      }
    }, 1000)
  }
  

  
  const formatTime = (seconds: number): string => {
    const minutes = Math.floor(seconds / 60)
    const remainingSeconds = seconds % 60
    return minutes > 0 
      ? `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`
      : remainingSeconds.toString()
  }
  
  const setPhoneInputFocused = (focused: boolean) => {
    state.value.isPhoneFocused = focused
  }
  
  const focusCodeInput = (index: number) => {
    setTimeout(() => {
      const inputs = document.querySelectorAll('.code-input')
      const input = inputs[index] as HTMLInputElement
      if (input) {
        input.focus()
      }
    }, 10)
  }
  
  // Обработчик клавиши Escape
  const handleEscape = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && state.value.isOpen) {
      closeModal()
    }
  }
  
  // Lifecycle
  onMounted(() => {
    document.addEventListener('keydown', handleEscape)
  })
  
  onUnmounted(() => {
    document.removeEventListener('keydown', handleEscape)
    clearTimers()
  })
  
  return {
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
  }
}
