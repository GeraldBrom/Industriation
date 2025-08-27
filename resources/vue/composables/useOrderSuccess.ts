import { onMounted } from 'vue'
import { useCartManagement } from './useCartManagement.ts'
import type { Order } from '../domain/services/OrderDomainService.ts'

/**
 * Композабл для управления логикой страницы успешного заказа
 */
export function useOrderSuccess(order: Order) {
  const cartManagement = useCartManagement()

  /**
   * Склоняет слово "штука" в зависимости от количества
   */
  function getQuantityDeclination(count: number): string {
    const lastDigit = count % 10
    const lastTwoDigits = count % 100
    
    if (lastTwoDigits >= 11 && lastTwoDigits <= 14) {
      return "штук"
    }
    
    switch (lastDigit) {
      case 1:
        return "штука"
      case 2:
      case 3:
      case 4:
        return "штуки"
      default:
        return "штук"
    }
  }

  /**
   * Форматирует цену с разделителями тысяч
   */
  function formatPrice(price: number): string {
    return price.toLocaleString('ru-RU') + ' ₽'
  }

  /**
   * Добавляет товар в избранное
   */
  function addToWishlist(productId: number) {
    if (typeof (window as any).wishlist !== 'undefined' && (window as any).wishlist.add) {
      (window as any).wishlist.add(productId)
    }
  }

  /**
   * Переход в каталог
   */
  function goToCatalog() {
    window.location.href = '/catalog/'
  }

  /**
   * Очистка корзины после успешного заказа
   */
  async function clearCart() {
    try {
      await cartManagement.clearCart()
    } catch (error) {
      console.error('Ошибка при очистке корзины:', error)
    }
  }

  /**
   * Отправка аналитических событий
   */
  function sendAnalytics() {
    // Google Analytics
    if (typeof (window as any).gaAction === 'function') {
      (window as any).gaAction('click', 'order', 'checkout', order.total_amount)
    }
    
    // Yandex Metrica
    if (typeof (window as any).ymAction === 'function') {
      (window as any).ymAction('final_zakaz')
    }
  }

  /**
   * Инициализация компонента
   */
  async function initialize() {
    // Очищаем корзину при успешном заказе
    await clearCart()
    
    // Отправляем аналитику
    sendAnalytics()
  }

  return {
    getQuantityDeclination,
    formatPrice,
    addToWishlist,
    goToCatalog,
    clearCart,
    initialize
  }
}
