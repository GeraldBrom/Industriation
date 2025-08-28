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
    console.log('🔍 Проверка авторизации пользователя...')
    
    // Сначала проверяем authStore
    console.log('📊 AuthStore.isAuthenticated:', authStore.isAuthenticated)
    if (authStore.isAuthenticated) {
      console.log('✅ Пользователь авторизован через authStore')
      return true
    }

    // Альтернативные способы проверки авторизации (как в HybridCartRepository)
    // Проверяем наличие токена авторизации
    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token') ||
                      document.cookie.includes('auth_token=')
    
    console.log('🔑 Токен авторизации найден:', !!authToken)
    if (authToken) {
      console.log('✅ Пользователь авторизован через токен')
      return true
    }
    
    // Дополнительная проверка через мета-тег
    const metaAuth = document.querySelector('meta[name="user-authenticated"]')
    const hasMetaAuth = metaAuth && metaAuth.getAttribute('content') === 'true'
    console.log('🏷️ Мета-тег user-authenticated:', hasMetaAuth)
    if (hasMetaAuth) {
      console.log('✅ Пользователь авторизован через мета-тег')
      return true
    }
    
    // Проверяем глобальную переменную Laravel
    const hasLaravelUser = typeof window !== 'undefined' && (window as any).Laravel && (window as any).Laravel.user
    console.log('🌐 Laravel.user найден:', hasLaravelUser)
    if (hasLaravelUser) {
      console.log('✅ Пользователь авторизован через Laravel.user')
      return true
    }
    
    console.log('❌ Пользователь не авторизован')
    return false
  }

  // Обработка оформления заказа
  const processOrder = () => {
    // Проверяем авторизацию пользователя
    if (isUserAuthenticated()) {
      // Пользователь авторизован - сразу оформляем заказ
      console.log('Пользователь авторизован, оформляем заказ напрямую')
      emit('processOrder')
    } else {
      // Пользователь не авторизован - показываем модальное окно для подтверждения номера (режим регистрации)
      console.log('Пользователь не авторизован, показываем модальное окно подтверждения')
      if (confirmationModalRef.value) {
        confirmationModalRef.value.openModal()
      }
    }
  }

  // Обработчик успешного подтверждения номера
  const handlePhoneConfirmed = () => {
    // После подтверждения номера продолжаем с оформлением заказа
    emit('processOrder')
  }

  // Обработчик глобального события подтверждения номера
  const handleGlobalPhoneConfirmed = (event: Event) => {
    const customEvent = event as CustomEvent
    console.log('Получено событие phoneConfirmed:', customEvent.detail)
    
    // Проверяем режим подтверждения
    const mode = customEvent.detail?.mode
    const confirmed = customEvent.detail?.confirmed
    
    if (mode === 'registration' && confirmed) {
      // Режим регистрации - номер подтвержден без авторизации
      // Продолжаем оформление заказа без входа в систему
      console.log('Номер подтвержден в режиме регистрации, продолжаем оформление заказа')
      handlePhoneConfirmed()
    } else if (mode === 'confirmation' && confirmed) {
      // Режим подтверждения - пользователь был авторизован
      // Продолжение оформления заказа после подтверждения номера
      console.log('Номер подтвержден в режиме подтверждения')
      handlePhoneConfirmed()
    } else {
      console.warn('Неизвестный режим подтверждения или номер не подтвержден:', mode, confirmed)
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
