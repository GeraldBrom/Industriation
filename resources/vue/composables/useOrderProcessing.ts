import { ref, computed } from 'vue'
import { ProcessOrderUseCase } from '../application/useCase/ProcessOrderUseCase.ts'
import { cartServiceSingleton } from '../infrastructure/services/CartServiceSingleton.ts'
import type { Order, CustomerData, ShippingData, PaymentData } from '../domain/services/OrderDomainService.ts'

// Используем синглтон для обеспечения единого состояния
const processOrderUseCase = new ProcessOrderUseCase(cartServiceSingleton.cartApplicationService)

export function useOrderProcessing() {
  const isProcessing = ref(false)
  const error = ref<string | null>(null)
  const successOrder = ref<Order | null>(null)

  const resetError = () => {
    error.value = null
  }

  const resetSuccess = () => {
    successOrder.value = null
  }

  /**
   * Обрабатывает создание заказа
   */
  const processOrder = async (
    customerData: CustomerData,
    shippingData: ShippingData,
    paymentData: PaymentData
  ): Promise<boolean> => {
    try {
      isProcessing.value = true
      resetError()
      resetSuccess()

      const result = await processOrderUseCase.execute(
        customerData,
        shippingData,
        paymentData
      )

      if (result.success && result.order) {
        successOrder.value = result.order
        return true
      } else {
        console.error('❌ UseOrderProcessing: Ошибка создания заказа:', result.errors);
        error.value = result.errors?.join(', ') || 'Произошла ошибка при оформлении заказа'
        return false
      }
    } catch (err) {
      error.value = err instanceof Error ? err.message : 'Неизвестная ошибка'
      return false
    } finally {
      isProcessing.value = false
    }
  }

  return {
    // State
    isProcessing: computed(() => isProcessing.value),
    error: computed(() => error.value),
    successOrder: computed(() => successOrder.value),

    // Actions
    processOrder,
    resetError,
    resetSuccess
  }
}
