import { CartApplicationService } from '../services/CartApplicationService.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartItem } from '../../domain/entities/CartItem.ts'

export class ManageCartUseCase {
  constructor(private cartService: CartApplicationService) {}

  /**
   * Загружает корзину
   */
  async loadCart(): Promise<{ success: boolean; cart?: Cart; error?: string }> {
    try {
      const cart = await this.cartService.getCurrentCart()
      return { success: true, cart: cart || undefined }
    } catch (error) {
      console.error('Ошибка загрузки корзины:', error)
      return { 
        success: false, 
        error: error instanceof Error ? error.message : 'Не удалось загрузить корзину' 
      }
    }
  }

  /**
   * Добавляет товар в корзину
   */
  async addToCart(productId: number, quantity: number = 1): Promise<{ success: boolean; cart?: Cart; error?: string }> {
    try {
      const cart = await this.cartService.addToCart(productId, quantity)
      return { success: true, cart }
    } catch (error) {
      console.error('Ошибка добавления товара в корзину:', error)
      return { 
        success: false, 
        error: error instanceof Error ? error.message : 'Не удалось добавить товар в корзину' 
      }
    }
  }

  /**
   * Обновляет количество товара в корзине
   */
  async updateQuantity(productId: number, quantity: number): Promise<{ success: boolean; cart?: Cart; error?: string }> {
    try {
      const cart = await this.cartService.updateQuantity(productId, quantity)
      return { success: true, cart }
    } catch (error) {
      console.error('Ошибка обновления количества:', error)
      return { 
        success: false, 
        error: error instanceof Error ? error.message : 'Не удалось обновить количество товара' 
      }
    }
  }

  /**
   * Удаляет товар из корзины
   */
  async removeFromCart(productId: number): Promise<{ success: boolean; cart?: Cart; error?: string }> {
    try {
      const cart = await this.cartService.removeFromCart(productId)
      return { success: true, cart }
    } catch (error) {
      console.error('Ошибка удаления товара:', error)
      return { 
        success: false, 
        error: error instanceof Error ? error.message : 'Не удалось удалить товар из корзины' 
      }
    }
  }

  /**
   * Очищает корзину
   */
  async clearCart(): Promise<{ success: boolean; cart?: Cart; error?: string }> {
    try {
      const cart = await this.cartService.clearCart()
      return { success: true, cart }
    } catch (error) {
      console.error('Ошибка очистки корзины:', error)
      return { 
        success: false, 
        error: error instanceof Error ? error.message : 'Не удалось очистить корзину' 
      }
    }
  }

  /**
   * Получает статистику корзины
   */
  async getCartStatistics(): Promise<{
    totalItems: number
    totalAmount: number
    currency: string
    isEmpty: boolean
  }> {
    try {
      return await this.cartService.getCartStatistics()
    } catch (error) {
      console.error('Ошибка получения статистики корзины:', error)
      return {
        totalItems: 0,
        totalAmount: 0,
        currency: 'RUB',
        isEmpty: true
      }
    }
  }
}
