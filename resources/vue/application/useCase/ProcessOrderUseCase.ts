import { CartApplicationService } from '../services/CartApplicationService.ts'
import { OrderDomainService, type Order, type CustomerData, type ShippingData, type PaymentData } from '../../domain/services/OrderDomainService.ts'
import { OrderApiService } from '../../infrastructure/services/OrderApiService.ts'

export class ProcessOrderUseCase {
  private orderApiService: OrderApiService

  constructor(private cartService: CartApplicationService) {
    this.orderApiService = new OrderApiService()
  }

  /**
   * Обрабатывает создание заказа
   */
  async execute(
    customerData: CustomerData,
    shippingData: ShippingData,
    paymentData: PaymentData
  ): Promise<{ success: boolean; order?: Order; errors?: string[] }> {
    try {
      // Получаем текущую корзину
      const cart = await this.cartService.getCurrentCart()
      
      if (!cart) {
        return { success: false, errors: ['Корзина не найдена'] }
      }

      // Валидируем данные заказа
      const validation = OrderDomainService.validateOrderData(
        cart,
        customerData,
        shippingData,
        paymentData
      )

      if (!validation.isValid) {
        return { success: false, errors: validation.errors }
      }

      // Получаем ID корзины для API запроса
      let cartId = cart.id?.value
      
      // Если корзина локальная (без ID), сначала сохраняем её на сервере
      if (!cartId) {
        const savedCart = await this.cartService.getCurrentCart()
        if (!savedCart || !savedCart.id) {
          return { success: false, errors: ['Не удалось получить ID корзины'] }
        }
        cartId = savedCart.id.value
      }

      // Отправляем заказ на сервер
      const order = await this.orderApiService.createOrder(
        cartId,
        customerData,
        shippingData,
        paymentData
      )

      // Очищаем корзину после успешного создания заказа
      await this.cartService.clearCart()

      return { success: true, order }
    } catch (error) {
      console.error('Ошибка при обработке заказа:', error)
      return { 
        success: false, 
        errors: [error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа'] 
      }
    }
  }
}
