import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartId } from '../../domain/value-objects/CartId.ts'
import { SessionId } from '../../domain/value-objects/SessionId.ts'
import { HttpCartRepository } from './HttpCartRepository.ts'
import { LocalStorageCartRepository } from './LocalStorageCartRepository.ts'

export class HybridCartRepository implements CartRepository {
  private httpRepository: HttpCartRepository
  private localStorageRepository: LocalStorageCartRepository

  constructor() {
    this.httpRepository = new HttpCartRepository()
    this.localStorageRepository = new LocalStorageCartRepository()
  }


  private isUserAuthenticated(): boolean {

    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token') ||
                      document.cookie.includes('auth_token=')
    
    if (authToken) {
      return true
    }
    

    const metaAuth = document.querySelector('meta[name="user-authenticated"]')
    if (metaAuth && metaAuth.getAttribute('content') === 'true') {
      return true
    }
    

    if (typeof window !== 'undefined' && (window as any).Laravel && (window as any).Laravel.user) {
      return true
    }
    
    return false
  }


  private getActiveRepository(): CartRepository {
    return this.isUserAuthenticated() ? this.httpRepository : this.localStorageRepository
  }

  async findById(id: CartId): Promise<Cart | null> {
    return await this.getActiveRepository().findById(id)
  }

  async findByUserId(userId: number): Promise<Cart | null> {

    if (this.isUserAuthenticated()) {
      return await this.httpRepository.findByUserId(userId)
    }
    return null
  }

  async findBySessionId(sessionId: SessionId): Promise<Cart | null> {
    return await this.getActiveRepository().findBySessionId(sessionId)
  }

  async getCurrentCart(): Promise<Cart | null> {
    return await this.getActiveRepository().getCurrentCart()
  }

  async save(cart: Cart): Promise<Cart> {

    return await this.httpRepository.save(cart)
  }

  async addItem(productId: number, quantity: number): Promise<Cart> {
    // Всегда используем HTTP репозиторий для добавления товаров
    // Это гарантирует, что товары сохраняются на сервере даже для гостей
    try {
      const cart = await this.httpRepository.addItem(productId, quantity)
      
      // Также сохраняем в localStorage для offline доступа
      if (!this.isUserAuthenticated()) {
        await this.localStorageRepository.save(cart)
      }
      
      return cart
    } catch (error) {
      // Fallback на localStorage если HTTP не работает
      return await this.localStorageRepository.addItem(productId, quantity)
    }
  }

  async updateItemQuantity(productId: number, quantity: number): Promise<Cart> {
    // Всегда используем HTTP репозиторий для обновления количества
    try {
      const cart = await this.httpRepository.updateItemQuantity(productId, quantity)
      
      // Также обновляем в localStorage для offline доступа
      if (!this.isUserAuthenticated()) {
        await this.localStorageRepository.save(cart)
      }
      
      return cart
    } catch (error) {
      return await this.localStorageRepository.updateItemQuantity(productId, quantity)
    }
  }

  async removeItem(productId: number): Promise<Cart> {
    // Всегда используем HTTP репозиторий для удаления товаров
    try {
      const cart = await this.httpRepository.removeItem(productId)
      
      // Также обновляем в localStorage для offline доступа
      if (!this.isUserAuthenticated()) {
        await this.localStorageRepository.save(cart)
      }
      
      return cart
    } catch (error) {
      return await this.localStorageRepository.removeItem(productId)
    }
  }

  async clear(): Promise<Cart> {
    // Всегда используем HTTP репозиторий для очистки корзины
    try {
      const cart = await this.httpRepository.clear()
      
      // Также очищаем localStorage
      if (!this.isUserAuthenticated()) {
        await this.localStorageRepository.clear()
      }
      
      return cart
    } catch (error) {
      return await this.localStorageRepository.clear()
    }
  }

  async merge(): Promise<Cart> {
    if (this.isUserAuthenticated()) {

      return await this.httpRepository.merge()
    } else {

      return await this.localStorageRepository.getCurrentCart() || 
             this.localStorageRepository.createEmptyCart()
    }
  }


  async syncCartOnLogin(): Promise<Cart> {
    const localCartData = this.localStorageRepository.getCartDataForSync()
    
    try {
      if (!localCartData || !localCartData.items || localCartData.items.length === 0) {
        const cart = await this.httpRepository.getCurrentCart() || Cart.create(null, null)
        return cart
      }

      const serverCart = await this.httpRepository.merge()
      this.localStorageRepository.clearLocalStorage()
      
      return serverCart
    } catch (error) {
      // Fallback: используем данные из localStorage если они есть
      if (localCartData && localCartData.items && localCartData.items.length > 0) {
        // Создаем корзину правильно, используя fromApiResponse для корректной инициализации всех свойств
        const cart = Cart.fromApiResponse({
          id: null,
          user_id: localCartData.user_id,
          session_id: localCartData.session_id,
          total_amount: localCartData.total_amount,
          currency: localCartData.currency,
          items_count: localCartData.items_count || localCartData.items.length,
          expires_at: null,
          items: localCartData.items
        })
        
        // Очищаем localStorage только после успешного создания fallback корзины
        this.localStorageRepository.clearLocalStorage()
        
        return cart
      }
      
      // Если нет данных в localStorage, пытаемся получить серверную корзину
      const cart = await this.httpRepository.getCurrentCart() || Cart.create(null, null)
      return cart
    }
  }


  async syncCartOnLogout(): Promise<Cart> {
    try {

      const emptyCart = Cart.create(null, null)
      return await this.localStorageRepository.save(emptyCart)
    } catch (error) {
      return Cart.create(null, null)
    }
  }


  getCurrentMode(): 'http' | 'localStorage' {
    return this.isUserAuthenticated() ? 'http' : 'localStorage'
  }


  getAuthDebugInfo(): {
    isAuthenticated: boolean
    mode: 'http' | 'localStorage'
    authToken: boolean
    metaAuth: boolean
    laravelUser: boolean
  } {
    const authToken = !!(localStorage.getItem('auth_token') || 
                        sessionStorage.getItem('auth_token') ||
                        document.cookie.includes('auth_token='))
    
    const metaAuth = document.querySelector('meta[name="user-authenticated"]')
    const hasMetaAuth = metaAuth && metaAuth.getAttribute('content') === 'true'
    
    const hasLaravelUser = typeof window !== 'undefined' && 
                          (window as any).Laravel && 
                          (window as any).Laravel.user
    
    const isAuthenticated = this.isUserAuthenticated()
    
    return {
      isAuthenticated,
      mode: this.getCurrentMode(),
      authToken,
      metaAuth: !!hasMetaAuth,
      laravelUser: !!hasLaravelUser
    }
  }
}
