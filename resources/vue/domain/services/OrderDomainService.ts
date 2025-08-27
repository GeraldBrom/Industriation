import { Cart } from '../entities/Cart.ts'
import { CartItem } from '../entities/CartItem.ts'

export interface OrderItem {
  id: number
  name: string
  sku: string
  price: number
  quantity: number
  image?: string
}

export interface Order {
  increment_id: string
  customer_name: string
  customer_phone: string
  customer_email: string
  total_amount: number
  shipping_title: string
  payment_title: string
  order_items: OrderItem[]
}

export interface CustomerData {
  firstname: string
  lastname: string
  email: string
  phone: string
}

export interface ShippingData {
  method: string
  city: string
  address: string
}

export interface PaymentData {
  inn: string
  kpp: string
}

export class OrderDomainService {
  /**
   * Создает заказ из корзины и данных клиента
   */
  static createOrder(
    cart: Cart,
    customerData: CustomerData,
    shippingData: ShippingData,
    paymentData: PaymentData
  ): Order {
    if (!cart || cart.isEmpty()) {
      throw new Error('Корзина пуста')
    }

    const incrementId = this.generateOrderId()
    const customerName = `${customerData.firstname} ${customerData.lastname}`
    const shippingTitle = this.getShippingTitle(shippingData.method)

    return {
      increment_id: incrementId,
      customer_name: customerName,
      customer_phone: customerData.phone,
      customer_email: customerData.email,
      total_amount: cart.totalAmount,
      shipping_title: shippingTitle,
      payment_title: 'Безналичный расчет',
      order_items: cart.items.map(item => this.mapCartItemToOrderItem(item))
    }
  }

  /**
   * Преобразует элемент корзины в элемент заказа
   */
  private static mapCartItemToOrderItem(cartItem: CartItem): OrderItem {
    return {
      id: cartItem.productId,
      name: cartItem.product?.name || 'Товар',
      sku: cartItem.product?.sku || 'N/A',
      price: cartItem.unitPrice,
      quantity: cartItem.quantity,
      image: cartItem.product?.mainImage
    }
  }

  /**
   * Генерирует уникальный ID заказа
   */
  private static generateOrderId(): string {
    return `ORD-${Date.now()}`
  }

  /**
   * Получает название способа доставки
   */
  private static getShippingTitle(method: string): string {
    switch (method) {
      case 'pickup.pickup':
        return 'Самовывоз'
      case 'othershipping.othershipping':
        return 'Доставка'
      default:
        return 'Самовывоз'
    }
  }

  /**
   * Валидирует данные заказа перед созданием
   */
  static validateOrderData(
    cart: Cart,
    customerData: CustomerData,
    shippingData: ShippingData,
    paymentData: PaymentData
  ): { isValid: boolean; errors: string[] } {
    const errors: string[] = []

    // Валидация корзины
    if (!cart || cart.isEmpty()) {
      errors.push('Корзина пуста')
    }

    // Валидация данных клиента
    if (!customerData.firstname.trim()) {
      errors.push('Имя обязательно для заполнения')
    }
    if (!customerData.lastname.trim()) {
      errors.push('Фамилия обязательна для заполнения')
    }
    if (!customerData.email.trim()) {
      errors.push('Email обязателен для заполнения')
    }
    if (!customerData.phone.trim()) {
      errors.push('Телефон обязателен для заполнения')
    }

    // Валидация доставки
    if (shippingData.method === 'othershipping.othershipping') {
      if (!shippingData.city.trim()) {
        errors.push('Город доставки обязателен')
      }
      if (!shippingData.address.trim()) {
        errors.push('Адрес доставки обязателен')
      }
    }

    // Валидация платежных данных
    if (!paymentData.inn.trim()) {
      errors.push('ИНН обязателен для заполнения')
    }

    return {
      isValid: errors.length === 0,
      errors
    }
  }
}
