import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useCartManagement } from './useCartManagement.ts'
import { useAuthStore } from '../stores/authStore.ts'
import type { ShippingData } from '../domain/services/ShippingDomainService.ts'

interface CartSummaryProps {
  isProcessingOrder?: boolean
  shippingData?: ShippingData
}

interface CartSummaryEmits {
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


  // Форматирование цены
  const formatPrice = (price: number): string => {
    return price.toLocaleString('ru-RU') + ' ₽'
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
    
    // Methods
    formatPrice,
    processOrder,
    handlePhoneConfirmed,
    initializeEventListeners,
    cleanupEventListeners
  }
}
