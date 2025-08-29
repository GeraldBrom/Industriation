import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useCartManagement } from './useCartManagement.ts'
import { useAuthStore } from '../stores/authStore.ts'
import { ShippingDomainService, type ShippingData } from '../domain/services/ShippingDomainService.ts'

interface CartSummaryProps {
  showCheckoutForm: boolean
  isProcessingOrder?: boolean
  shippingData?: ShippingData
}

interface CartSummaryEmits {
  (e: 'toggleCheckoutForm'): void
  (e: 'processOrder'): void
}

/**
 * Композабл для управления логикой сводки корзины
 */
export function useCartSummary(props: CartSummaryProps, emit: CartSummaryEmits) {
  // Composables and stores
  const cartManagement = useCartManagement()
  const authStore = useAuthStore()

  // Состояние для модального окна подтверждения номера
  const confirmationModalRef = ref<any>(null)

  // Computed properties from cart management
  const isEmpty = computed(() => cartManagement.isEmpty.value)
  const totalAmount = computed(() => cartManagement.totalAmount.value)

  // Вычисляемое свойство для отображения способа доставки
  const shippingMethodDisplay = computed(() => {
    const method = props.shippingData?.method || 'pickup.pickup'
    return ShippingDomainService.getShippingMethodDisplay(method)
  })

  // Вычисляемое свойство для отображения адреса доставки
  const shippingAddressDisplay = computed(() => {
    return ShippingDomainService.getShippingAddressDisplay(props.shippingData)
  })

  // Вычисляемое свойство для расписания доставки
  const shippingSchedule = computed(() => {
    const method = props.shippingData?.method || 'pickup.pickup'
    return ShippingDomainService.getShippingSchedule(method)
  })

  // Вычисляемое свойство для стоимости доставки
  const shippingCost = computed(() => {
    const method = props.shippingData?.method || 'pickup.pickup'
    return ShippingDomainService.getShippingCost(method)
  })

  // Форматирование цены
  const formatPrice = (price: number): string => {
    return price.toLocaleString('ru-RU') + ' ₽'
  }

  // Переключение формы оформления заказа
  const toggleCheckoutForm = () => {
    emit('toggleCheckoutForm')
  }

  // Функция для проверки авторизации пользователя
  const isUserAuthenticated = (): boolean => {
    // Сначала проверяем authStore
    if (authStore.isAuthenticated) {
      return true
    }

    // Альтернативные способы проверки авторизации (как в HybridCartRepository)
    // Проверяем наличие токена авторизации
    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token') ||
                      document.cookie.includes('auth_token=')
    
    if (authToken) {
      return true
    }
    
    // Дополнительная проверка через мета-тег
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
  }

  // Обработка оформления заказа
  const processOrder = () => {
    // Теперь авторизация интегрирована в форму оформления заказа
    // Просто оформляем заказ без проверки авторизации
    emit('processOrder')
  }

  // Обработчик успешного подтверждения номера
  const handlePhoneConfirmed = () => {
    // После подтверждения номера продолжаем с оформлением заказа
    emit('processOrder')
  }

  // Обработчик глобального события подтверждения номера
  const handleGlobalPhoneConfirmed = (event: Event) => {
    const customEvent = event as CustomEvent
    
    // Проверяем режим подтверждения
    const mode = customEvent.detail?.mode
    const confirmed = customEvent.detail?.confirmed
    
    if (mode === 'registration' && confirmed) {
      // Режим регистрации - номер подтвержден без авторизации
      // Продолжаем оформление заказа без входа в систему
      handlePhoneConfirmed()
    } else if (mode === 'confirmation' && confirmed) {
      // Режим подтверждения - пользователь был авторизован
      // Продолжение оформления заказа после подтверждения номера
      handlePhoneConfirmed()
    }
  }

  // Инициализация и очистка событий
  const initializeEventListeners = () => {
    document.addEventListener('phoneConfirmed', handleGlobalPhoneConfirmed as EventListener)
  }

  const cleanupEventListeners = () => {
    document.removeEventListener('phoneConfirmed', handleGlobalPhoneConfirmed as EventListener)
  }

  return {
    // Refs
    confirmationModalRef,
    
    // Computed properties
    isEmpty,
    totalAmount,
    shippingMethodDisplay,
    shippingAddressDisplay,
    shippingSchedule,
    shippingCost,
    
    // Methods
    formatPrice,
    toggleCheckoutForm,
    processOrder,
    handlePhoneConfirmed,
    initializeEventListeners,
    cleanupEventListeners
  }
}
