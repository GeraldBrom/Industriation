import { CartApplicationService } from '../services/CartApplicationService.ts'
import { OrderDomainService, type Order, type CustomerData, type ShippingData, type PaymentData } from '../../domain/services/OrderDomainService.ts'
import { OrderApiService } from '../../infrastructure/services/OrderApiService.ts'
import { useCartStore } from '../../stores/cartStore.ts'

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
      // Используем cartStore вместо cartService для получения актуальной корзины (включая fallback данные)
      const cartStore = useCartStore()
      
      // Проверяем наличие корзины в cartStore
      if (!cartStore.cart || cartStore.isEmpty) {
        return { success: false, errors: ['Корзина пуста'] }
      }
      
      const cart = cartStore.cart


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
      
      // Сохраняем данные заказа для страницы успеха
      if (order) {
        localStorage.setItem('lastOrderData', JSON.stringify({
          increment_id: order.increment_id,
          total_amount: order.total_amount,
          order_items: order.order_items || [],
          customer_name: order.customer_name,
          customer_phone: order.customer_phone,
          customer_email: order.customer_email,
          shipping_title: order.shipping_title,
          payment_title: order.payment_title
        }));
      }
      
      // НЕ очищаем корзину на сервере - товары должны остаться в БД для истории
      // Очищаем только локальное состояние frontend
      cartStore.clearLocalCart()

      return { success: true, order }
    } catch (error) {
      return { 
        success: false, 
        errors: [error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа'] 
      }
    }
  }
}
