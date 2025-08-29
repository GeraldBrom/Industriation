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
  function formatPrice(price: number | undefined): string {
    if (price === undefined || price === null || isNaN(price)) {
      return '0 ₽'
    }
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
    // Пытаемся получить данные заказа из localStorage если они не переданы
    const savedOrderData = localStorage.getItem('lastOrderData');
    if (savedOrderData && !order.increment_id) {
      try {
        const parsedOrderData = JSON.parse(savedOrderData);
        
        // Обновляем данные заказа
        order.increment_id = parsedOrderData.increment_id;
        order.total_amount = parsedOrderData.total_amount;
        order.order_items = parsedOrderData.order_items || [];
        order.customer_name = parsedOrderData.customer_name;
        order.customer_phone = parsedOrderData.customer_phone;
        order.customer_email = parsedOrderData.customer_email;
        order.shipping_title = parsedOrderData.shipping_title;
        order.payment_title = parsedOrderData.payment_title;
        
        // Очищаем сохраненные данные после использования
        localStorage.removeItem('lastOrderData');
      } catch (error) {
        console.error('Ошибка при парсинге данных заказа из localStorage:', error);
      }
    }
    
    // НЕ очищаем корзину на сервере - товары должны остаться в БД для истории
    // Корзина уже очищена локально в ProcessOrderUseCase
    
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
