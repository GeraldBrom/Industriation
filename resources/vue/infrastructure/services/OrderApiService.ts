import type { Order, CustomerData, ShippingData, PaymentData } from '../../domain/services/OrderDomainService.ts'

export interface CreateOrderApiRequest {
  cart_id: number
  customer_inn?: string
  customer_kpp?: string
  customer_first_name: string
  customer_last_name: string
  customer_phone: string
  customer_email: string
  delivery_type: 'pickup' | 'terminal'
  delivery_city?: string
  delivery_address?: string
  notes?: string
}

export interface CreateOrderApiResponse {
  data: {
    id: number
    order_number: string
    customer: {
      full_name: string
      phone: string
      email: string
    }
    financial: {
      total_amount: {
        amount: number
      }
    }
    delivery: {
      type: {
        label: string
      }
    }
    items: Array<{
      id: number
      product_id: number
      product: {
        sku: string
        name: string
        image_url?: string
      }
      quantity: number
      pricing: {
        unit_price: {
          amount: number
        }
      }
    }>
  }
}

export class OrderApiService {
  private readonly baseUrl = '/api'

  // CSRF токен больше не нужен для API маршрутов

  /**
   * Создает заказ на сервере
   */
  async createOrder(
    cartId: number,
    customerData: CustomerData,
    shippingData: ShippingData,
    paymentData: PaymentData
  ): Promise<Order> {
    try {
      const requestData: CreateOrderApiRequest = {
        cart_id: cartId,
        customer_inn: paymentData.inn || undefined,
        customer_kpp: paymentData.kpp || undefined,
        customer_first_name: customerData.firstname,
        customer_last_name: customerData.lastname,
        customer_phone: customerData.phone,
        customer_email: customerData.email,
        delivery_type: this.mapShippingMethodToDeliveryType(shippingData.method),
        delivery_city: shippingData.city || undefined,
        delivery_address: shippingData.address || undefined
      }

      const response = await this.makeRequest(`${this.baseUrl}/orders`, 'POST', requestData)
      
      return this.mapApiResponseToOrder(response.data)
    } catch (error) {
      console.error('Ошибка при создании заказа:', error)
      throw new Error(this.getErrorMessage(error))
    }
  }

  /**
   * Преобразует метод доставки фронтенда в тип доставки API
   */
  private mapShippingMethodToDeliveryType(method: string): 'pickup' | 'terminal' {
    switch (method) {
      case 'pickup.pickup':
        return 'pickup'
      case 'othershipping.othershipping':
        return 'terminal'
      default:
        return 'pickup'
    }
  }

  /**
   * Преобразует ответ API в объект заказа для фронтенда
   */
  private mapApiResponseToOrder(apiData: CreateOrderApiResponse['data']): Order {
    return {
      increment_id: apiData.order_number,
      customer_name: apiData.customer.full_name,
      customer_phone: apiData.customer.phone,
      customer_email: apiData.customer.email,
      total_amount: apiData.financial.total_amount.amount,
      shipping_title: apiData.delivery.type.label,
      payment_title: 'Безналичный расчет', // Пока захардкодим, так как в API нет этого поля
      order_items: apiData.items.map(item => ({
        id: item.id,
        name: item.product.name,
        sku: item.product.sku,
        price: item.pricing.unit_price.amount,
        quantity: item.quantity,
        image: item.product.image_url
      }))
    }
  }

  /**
   * Извлекает сообщение об ошибке
   */
  private getErrorMessage(error: any): string {
    if (error?.response?.data?.message) {
      return error.response.data.message
    }
    
    if (error?.response?.data?.errors) {
      const errors = error.response.data.errors
      if (typeof errors === 'object') {
        return Object.values(errors).flat().join(', ')
      }
    }
    
    if (error?.message) {
      return error.message
    }
    
    return 'Произошла ошибка при создании заказа'
  }

  private async makeRequest(url: string, method: string, body?: any): Promise<any> {
    const headers: Record<string, string> = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    }

    // Для API маршрутов CSRF токен не требуется
    console.log('ℹ️ API запрос без CSRF токена:', method, url)

    const options: RequestInit = {
      method,
      headers,
      credentials: 'include',
    }

    if (body && (method === 'POST' || method === 'PUT')) {
      options.body = JSON.stringify(body)
    }

    const response = await fetch(url, options)

    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}))
      console.error('❌ Ошибка API запроса:', response.status, errorData)
      throw new Error(errorData.message || `HTTP ${response.status}: ${response.statusText}`)
    }

    return await response.json()
  }
}
