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

  /**
   * Проверяет, авторизован ли пользователь
   */
  private isUserAuthenticated(): boolean {
    // Проверяем наличие токена авторизации
    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token') ||
                      document.cookie.includes('auth_token=')
    
    if (authToken) {
      return true
    }
    
    // Дополнительная проверка через мета-тег или глобальную переменную
    const metaAuth = document.querySelector('meta[name="user-authenticated"]')
    if (metaAuth && metaAuth.getAttribute('content') === 'true') {
      return true
    }
    
    // Проверяем глобальную переменную (если установлена Laravel)
    if (typeof window !== 'undefined' && (window as any).Laravel && (window as any).Laravel.user) {
      return true
    }
    
    return false
  }

  /**
   * Получает активный репозиторий в зависимости от статуса авторизации
   */
  private getActiveRepository(): CartRepository {
    return this.isUserAuthenticated() ? this.httpRepository : this.localStorageRepository
  }

  async findById(id: CartId): Promise<Cart | null> {
    return await this.getActiveRepository().findById(id)
  }

  async findByUserId(userId: number): Promise<Cart | null> {
    // Только для авторизованных пользователей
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
    return await this.getActiveRepository().save(cart)
  }

  async addItem(productId: number, quantity: number): Promise<Cart> {
    return await this.getActiveRepository().addItem(productId, quantity)
  }

  async updateItemQuantity(productId: number, quantity: number): Promise<Cart> {
    return await this.getActiveRepository().updateItemQuantity(productId, quantity)
  }

  async removeItem(productId: number): Promise<Cart> {
    return await this.getActiveRepository().removeItem(productId)
  }

  async clear(): Promise<Cart> {
    return await this.getActiveRepository().clear()
  }

  async merge(): Promise<Cart> {
    if (this.isUserAuthenticated()) {
      // Если пользователь авторизован, пытаемся объединить корзины
      return await this.httpRepository.merge()
    } else {
      // Для неавторизованных пользователей merge не имеет смысла
      return await this.localStorageRepository.getCurrentCart() || 
             this.localStorageRepository.createEmptyCart()
    }
  }

  /**
   * Синхронизация корзины при авторизации пользователя
   */
  async syncCartOnLogin(): Promise<Cart> {
    try {
      // Получаем данные из localStorage
      const localCartData = this.localStorageRepository.getCartDataForSync()
      
      if (!localCartData || !localCartData.items || localCartData.items.length === 0) {
        // Если локальная корзина пуста, просто получаем серверную
        return await this.httpRepository.getCurrentCart() || 
               Cart.create(null, null)
      }

      // Если есть товары в localStorage, отправляем их на сервер для объединения
      // Это можно сделать через специальный API endpoint или через merge
      const serverCart = await this.httpRepository.merge()
      
      // Очищаем localStorage после успешной синхронизации
      this.localStorageRepository.clearLocalStorage()
      
      return serverCart
    } catch (error) {
      console.error('Ошибка при синхронизации корзины:', error)
      // В случае ошибки возвращаем серверную корзину
      return await this.httpRepository.getCurrentCart() || 
             Cart.create(null, null)
    }
  }

  /**
   * Очистка серверной корзины при выходе из аккаунта
   */
  async syncCartOnLogout(): Promise<Cart> {
    try {
      // При выходе создаем новую локальную корзину
      const emptyCart = Cart.create(null, null)
      return await this.localStorageRepository.save(emptyCart)
    } catch (error) {
      console.error('Ошибка при создании локальной корзины:', error)
      return Cart.create(null, null)
    }
  }

  /**
   * Принудительное переключение на HTTP репозиторий (для тестирования)
   */
  forceHttpMode(): void {
    // Можно использовать для принудительного переключения
  }

  /**
   * Принудительное переключение на LocalStorage репозиторий (для тестирования)
   */
  forceLocalStorageMode(): void {
    // Можно использовать для принудительного переключения
  }

  /**
   * Получить информацию о текущем режиме
   */
  getCurrentMode(): 'http' | 'localStorage' {
    return this.isUserAuthenticated() ? 'http' : 'localStorage'
  }

  /**
   * Отладочный метод для проверки статуса авторизации
   */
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
