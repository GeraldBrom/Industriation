import { CartApplicationService } from '../services/CartApplicationService.ts'
import { OrderDomainService, type Order, type CustomerData, type ShippingData, type PaymentData } from '../../domain/services/OrderDomainService.ts'

export class ProcessOrderUseCase {
  constructor(private cartService: CartApplicationService) {}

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

      // Создаем заказ
      const order = OrderDomainService.createOrder(
        cart,
        customerData,
        shippingData,
        paymentData
      )

      // Здесь должна быть отправка заказа на сервер
      // Пока что возвращаем успешный результат
      await this.sendOrderToServer(order)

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

  /**
   * Отправляет заказ на сервер (заглушка)
   */
  private async sendOrderToServer(order: Order): Promise<void> {
    // TODO: Реализовать отправку заказа на сервер
    console.log('Отправка заказа на сервер:', order)
    
    // Имитация задержки сервера
    await new Promise(resolve => setTimeout(resolve, 1000))
  }
}
