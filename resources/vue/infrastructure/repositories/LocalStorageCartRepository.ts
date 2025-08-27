import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartId } from '../../domain/value-objects/CartId.ts'
import { SessionId } from '../../domain/value-objects/SessionId.ts'
import { CartItem } from '../../domain/entities/CartItem.ts'
import { Product } from '../../domain/entities/Product.ts'
import { CartDomainService } from '../../domain/services/CartDomainService.ts'
import { ProductApiService } from '../api/ProductApiService.ts'

export class LocalStorageCartRepository implements CartRepository {
  private readonly storageKey = 'cart_data'
  private readonly productApiService = new ProductApiService()

  async findById(id: CartId): Promise<Cart | null> {
    // LocalStorage не поддерживает поиск по ID
    return this.getCurrentCart()
  }

  async findByUserId(userId: number): Promise<Cart | null> {
    // LocalStorage не поддерживает поиск по user ID
    return null
  }

  async findBySessionId(sessionId: SessionId): Promise<Cart | null> {
    const cart = await this.getCurrentCart()
    if (cart && cart.sessionId?.equals(sessionId)) {
      return cart
    }
    return null
  }

  async getCurrentCart(): Promise<Cart | null> {
    try {
      const data = localStorage.getItem(this.storageKey)
      if (!data) {
        return this.createEmptyCart()
      }

      const cartData = JSON.parse(data)
      return Cart.fromApiResponse(cartData)
    } catch (error) {
      console.error('Ошибка при чтении корзины из localStorage:', error)
      return this.createEmptyCart()
    }
  }

  async save(cart: Cart): Promise<Cart> {
    try {
      const cartData = cart.toApiPayload()
      localStorage.setItem(this.storageKey, JSON.stringify(cartData))
      return cart
    } catch (error) {
      console.error('Ошибка при сохранении корзины в localStorage:', error)
      throw new Error('Не удалось сохранить корзину')
    }
  }

  async addItem(productId: number, quantity: number): Promise<Cart> {
    try {
      let cart = await this.getCurrentCart()
      if (!cart) {
        cart = this.createEmptyCart()
      }

      // Пытаемся получить реальные данные товара с сервера
      let product = await this.productApiService.getProductById(productId)
      
      // Если не удалось получить с сервера, создаем заглушку
      if (!product) {
        console.log('🚫 Не удалось получить товар с сервера, используем заглушку')
        product = this.productApiService.createFallbackProduct(productId)
      } else {
        console.log('✅ Товар получен с сервера:', {
          id: product.id,
          name: product.name,
          sku: product.sku,
          price: product.price
        })
      }
      
      const updatedCart = CartDomainService.addItemToCart(cart, product, quantity)
      return await this.save(updatedCart)
    } catch (error) {
      console.error('Ошибка при добавлении товара в корзину:', error)
      throw new Error('Не удалось добавить товар в корзину')
    }
  }

  async updateItemQuantity(productId: number, quantity: number): Promise<Cart> {
    try {
      const cart = await this.getCurrentCart()
      if (!cart) {
        throw new Error('Корзина не найдена')
      }

      const updatedCart = CartDomainService.updateItemQuantity(cart, productId, quantity)
      return await this.save(updatedCart)
    } catch (error) {
      console.error('Ошибка при обновлении количества:', error)
      throw error
    }
  }

  async removeItem(productId: number): Promise<Cart> {
    try {
      const cart = await this.getCurrentCart()
      if (!cart) {
        throw new Error('Корзина не найдена')
      }

      const updatedCart = CartDomainService.removeItemFromCart(cart, productId)
      return await this.save(updatedCart)
    } catch (error) {
      console.error('Ошибка при удалении товара из корзины:', error)
      throw error
    }
  }

  async clear(): Promise<Cart> {
    try {
      const emptyCart = this.createEmptyCart()
      return await this.save(emptyCart)
    } catch (error) {
      console.error('Ошибка при очистке корзины:', error)
      throw error
    }
  }

  async merge(): Promise<Cart> {
    // Для localStorage merge не имеет смысла, возвращаем текущую корзину
    return await this.getCurrentCart() || this.createEmptyCart()
  }

  createEmptyCart(): Cart {
    return Cart.create(null, this.generateSessionId())
  }

  private generateSessionId(): SessionId {
    // Генерируем уникальный ID сессии или берем из существующего
    let sessionId = localStorage.getItem('session_id')
    if (!sessionId) {
      sessionId = 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
      localStorage.setItem('session_id', sessionId)
    }
    return new SessionId(sessionId)
  }

  /**
   * Получить данные корзины для синхронизации с сервером
   */
  getCartDataForSync(): any {
    const data = localStorage.getItem(this.storageKey)
    return data ? JSON.parse(data) : null
  }

  /**
   * Очистить localStorage корзину (используется при авторизации)
   */
  clearLocalStorage(): void {
    localStorage.removeItem(this.storageKey)
  }
}
