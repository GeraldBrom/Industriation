import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartDomainService } from '../../domain/services/CartDomainService.ts'
import { Product } from '../../domain/entities/Product.ts'

export class CartApplicationService {
  constructor(private readonly cartRepository: CartRepository) {}

  async getCurrentCart(): Promise<Cart | null> {
    try {
      return await this.cartRepository.getCurrentCart()
    } catch (error) {
      console.error('Ошибка при получении корзины:', error)
      throw new Error('Не удалось загрузить корзину')
    }
  }

  async addToCart(productId: number, quantity: number = 1): Promise<Cart> {
    try {
      // Валидация входных данных
      if (productId <= 0) {
        throw new Error('Некорректный ID товара')
      }
      if (quantity <= 0) {
        throw new Error('Количество должно быть больше нуля')
      }

      return await this.cartRepository.addItem(productId, quantity)
    } catch (error) {
      console.error('Ошибка при добавлении товара в корзину:', error)
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось добавить товар в корзину')
    }
  }

  async updateQuantity(productId: number, quantity: number): Promise<Cart> {
    try {
      // Валидация входных данных
      if (productId <= 0) {
        throw new Error('Некорректный ID товара')
      }
      if (quantity < 0) {
        throw new Error('Количество не может быть отрицательным')
      }

      return await this.cartRepository.updateItemQuantity(productId, quantity)
    } catch (error) {
      console.error('Ошибка при обновлении количества:', error)
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось обновить количество товара')
    }
  }

  async removeFromCart(productId: number): Promise<Cart> {
    try {
      if (productId <= 0) {
        throw new Error('Некорректный ID товара')
      }

      return await this.cartRepository.removeItem(productId)
    } catch (error) {
      console.error('Ошибка при удалении товара из корзины:', error)
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось удалить товар из корзины')
    }
  }

  async clearCart(): Promise<Cart> {
    try {
      return await this.cartRepository.clear()
    } catch (error) {
      console.error('Ошибка при очистке корзины:', error)
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось очистить корзину')
    }
  }

  async mergeCart(): Promise<Cart> {
    try {
      return await this.cartRepository.merge()
    } catch (error) {
      console.error('Ошибка при объединении корзин:', error)
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось объединить корзины')
    }
  }

  /**
   * Получить количество товара в корзине
   */
  async getItemQuantity(productId: number): Promise<number> {
    try {
      const cart = await this.getCurrentCart()
      return cart ? cart.getItemQuantity(productId) : 0
    } catch (error) {
      console.error('Ошибка при получении количества товара:', error)
      return 0
    }
  }

  /**
   * Проверить, есть ли товар в корзине
   */
  async hasItem(productId: number): Promise<boolean> {
    try {
      const quantity = await this.getItemQuantity(productId)
      return quantity > 0
    } catch (error) {
      console.error('Ошибка при проверке наличия товара в корзине:', error)
      return false
    }
  }

  /**
   * Валидировать корзину
   */
  async validateCurrentCart(): Promise<{ isValid: boolean; errors: string[] }> {
    try {
      const cart = await this.getCurrentCart()
      if (!cart) {
        return { isValid: false, errors: ['Корзина не найдена'] }
      }

      return CartDomainService.validateCart(cart)
    } catch (error) {
      console.error('Ошибка при валидации корзины:', error)
      return { isValid: false, errors: ['Ошибка при валидации корзины'] }
    }
  }

  /**
   * Получить статистику корзины
   */
  async getCartStatistics(): Promise<{
    totalItems: number
    totalAmount: number
    currency: string
    isEmpty: boolean
  }> {
    try {
      const cart = await this.getCurrentCart()
      
      if (!cart) {
        return {
          totalItems: 0,
          totalAmount: 0,
          currency: 'RUB',
          isEmpty: true
        }
      }

      return {
        totalItems: cart.itemsCount,
        totalAmount: cart.totalAmount,
        currency: cart.currency,
        isEmpty: cart.isEmpty()
      }
    } catch (error) {
      console.error('Ошибка при получении статистики корзины:', error)
      return {
        totalItems: 0,
        totalAmount: 0,
        currency: 'RUB',
        isEmpty: true
      }
    }
  }
}
