import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartItem } from '../../domain/entities/CartItem.ts'
import { CartDomainService } from '../../domain/services/CartDomainService.ts'
import { ProductApiService } from '../../infrastructure/api/ProductApiService.ts'

export class CartApplicationService {
  constructor(private readonly cartRepository: CartRepository) {}

  async getCurrentCart(): Promise<Cart | null> {
    try {
      const cart = await this.cartRepository.getCurrentCart()
      if (cart) {

        return await this.syncCartPrices(cart)
      }
      return cart
    } catch (error) {
      throw new Error('Не удалось загрузить корзину')
    }
  }

  async addToCart(productId: number, quantity: number = 1): Promise<Cart> {
    try {

      if (productId <= 0) {
        throw new Error('Некорректный ID товара')
      }
      if (quantity <= 0) {
        throw new Error('Количество должно быть больше нуля')
      }

      return await this.cartRepository.addItem(productId, quantity)
    } catch (error) {
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось добавить товар в корзину')
    }
  }

  async updateQuantity(productId: number, quantity: number): Promise<Cart> {
    try {

      if (productId <= 0) {
        throw new Error('Некорректный ID товара')
      }
      if (quantity < 0) {
        throw new Error('Количество не может быть отрицательным')
      }

      return await this.cartRepository.updateItemQuantity(productId, quantity)
    } catch (error) {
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
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось объединить корзины')
    }
  }

  async saveCartToServer(): Promise<Cart> {
    try {
      const cart = await this.getCurrentCart()
      if (!cart) {
        throw new Error('Корзина не найдена')
      }

      if (cart.id) {
        return cart
      }

      const savedCart = await this.cartRepository.save(cart)
      return savedCart
    } catch (error) {
      if (error instanceof Error) {
        throw error
      }
      throw new Error('Не удалось сохранить корзину на сервере')
    }
  }


  async getItemQuantity(productId: number): Promise<number> {
    try {
      const cart = await this.getCurrentCart()
      return cart ? cart.getItemQuantity(productId) : 0
    } catch (error) {
      return 0
    }
  }


  async hasItem(productId: number): Promise<boolean> {
    try {
      const quantity = await this.getItemQuantity(productId)
      return quantity > 0
    } catch (error) {
      return false
    }
  }


  async validateCurrentCart(): Promise<{ isValid: boolean; errors: string[] }> {
    try {
      const cart = await this.getCurrentCart()
      if (!cart) {
        return { isValid: false, errors: ['Корзина не найдена'] }
      }

      return CartDomainService.validateCart(cart)
    } catch (error) {
      return { isValid: false, errors: ['Ошибка при валидации корзины'] }
    }
  }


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
      return {
        totalItems: 0,
        totalAmount: 0,
        currency: 'RUB',
        isEmpty: true
      }
    }
  }


  private async syncCartPrices(cart: Cart): Promise<Cart> {
    try {
      const productApiService = ProductApiService.getInstance()

      // Получаем все продукты одним batch-запросом
      const productIds = cart.items.map(item => item.productId)
      const productsMap = await productApiService.getProductsByIds(productIds)

      let hasChanges = false
      const updatedItems: any[] = []

      for (const item of cart.items) {
        const currentProduct = productsMap.get(item.productId)

        if (currentProduct && currentProduct.price !== item.unitPrice) {
          const updatedItem = new CartItem(
            item.id,
            item.productId,
            item.quantity,
            currentProduct.price,
            currentProduct.price * item.quantity,
            item.currency,
            currentProduct
          )
          updatedItems.push(updatedItem)
          hasChanges = true
        } else {
          updatedItems.push(item)
        }
      }

      if (hasChanges) {

        const totalAmount = updatedItems.reduce((sum, item) => sum + item.totalPrice, 0)
        
        const updatedCart = new Cart(
          cart.id,
          cart.userId,
          cart.sessionId,
          totalAmount,
          cart.currency,
          cart.itemsCount,
          cart.expiresAt,
          updatedItems
        )


        return updatedCart
      }

      return cart
    } catch (error) {
      return cart
    }
  }


  async forceSyncCartPrices(): Promise<Cart | null> {
    try {
      const cart = await this.cartRepository.getCurrentCart()
      if (!cart) {
        return null
      }

      // Очищаем кэш перед принудительной синхронизацией
      ProductApiService.getInstance().clearCache()

      return await this.syncCartPrices(cart)
    } catch (error) {
      throw new Error('Не удалось синхронизировать цены корзины')
    }
  }
}
