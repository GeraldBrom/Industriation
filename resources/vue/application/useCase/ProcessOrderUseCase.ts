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
      const cart = await this.cartService.getCurrentCart()
      
      if (!cart) {
        return { success: false, errors: ['Корзина не найдена'] }
      }


      const validation = OrderDomainService.validateOrderData(
        cart,
        customerData,
        shippingData,
        paymentData
      )

      if (!validation.isValid) {
        return { success: false, errors: validation.errors }
      }

      let cartId = cart.id?.value
      
      if (!cartId) {
        try {
          const savedCart = await this.cartService.saveCartToServer()
          
          if (!savedCart || !savedCart.id) {
            return { success: false, errors: ['Не удалось сохранить корзину на сервере'] }
          }
          cartId = savedCart.id.value
        } catch (error) {
          return { success: false, errors: ['Не удалось сохранить корзину на сервере'] }
        }
      }

      const order = await this.orderApiService.createOrder(
        cartId,
        customerData,
        shippingData,
        paymentData
      )
      
      await this.cartService.clearCart()

      return { success: true, order }
    } catch (error) {
      return { 
        success: false, 
        errors: [error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа'] 
      }
    }
  }
}
