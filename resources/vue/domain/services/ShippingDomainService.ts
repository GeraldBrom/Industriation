export interface ShippingMethod {
  id: string
  title: string
  address?: string
}

export interface ShippingData {
  method: string
  city: string
  address: string
}

/**
 * Доменный сервис для работы с доставкой
 */
export class ShippingDomainService {
  /**
   * Получает отображаемое название способа доставки
   */
  static getShippingMethodDisplay(method: string): string {
    switch (method) {
      case 'pickup.pickup':
        return 'Самовывоз'
      case 'othershipping.othershipping':
        return 'До адреса'
      default:
        return 'Самовывоз'
    }
  }

  /**
   * Получает адрес доставки для отображения
   */
  static getShippingAddressDisplay(shippingData?: ShippingData): string {
    if (!shippingData) {
      return 'Ростов-на-Дону: ул. Менжинского, д. 2м'
    }
    
    switch (shippingData.method) {
      case 'pickup.pickup':
        return 'Ростов-на-Дону: ул. Менжинского, д. 2м'
      case 'othershipping.othershipping':
        // Если данные о доставке заполнены, показываем их
        if (shippingData.city && shippingData.address) {
          return `${shippingData.city}: ${shippingData.address}`
        }
        // Если данные не заполнены, показываем placeholder
        return 'Укажите город и адрес доставки'
      default:
        return 'Ростов-на-Дону: ул. Менжинского, д. 2м'
    }
  }

  /**
   * Получает стоимость доставки
   */
  static getShippingCost(method: string): number {
    switch (method) {
      case 'pickup.pickup':
        return 0 // Самовывоз бесплатно
      case 'othershipping.othershipping':
        return 0 // Пока доставка бесплатная
      default:
        return 0
    }
  }

  /**
   * Получает расписание работы для способа доставки
   */
  static getShippingSchedule(method: string): string {
    switch (method) {
      case 'pickup.pickup':
        return 'Будни, с 8:00 до 17:00'
      case 'othershipping.othershipping':
        return 'Доставка в рабочие дни'
      default:
        return 'Будни, с 8:00 до 17:00'
    }
  }

  /**
   * Валидирует данные доставки
   */
  static validateShippingData(shippingData: ShippingData): { isValid: boolean; errors: string[] } {
    const errors: string[] = []

    if (!shippingData.method) {
      errors.push('Способ доставки не выбран')
    }

    if (shippingData.method === 'othershipping.othershipping') {
      if (!shippingData.city.trim()) {
        errors.push('Город доставки обязателен')
      }
      if (!shippingData.address.trim()) {
        errors.push('Адрес доставки обязателен')
      }
    }

    return {
      isValid: errors.length === 0,
      errors
    }
  }
}
