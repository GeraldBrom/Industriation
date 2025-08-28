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

      return await this.httpRepository.merge()
    } else {

      return await this.localStorageRepository.getCurrentCart() || 
             this.localStorageRepository.createEmptyCart()
    }
  }


  async syncCartOnLogin(): Promise<Cart> {
    try {

      const localCartData = this.localStorageRepository.getCartDataForSync()
      
      if (!localCartData || !localCartData.items || localCartData.items.length === 0) {

        return await this.httpRepository.getCurrentCart() || 
               Cart.create(null, null)
      }


      const serverCart = await this.httpRepository.merge()
      

      this.localStorageRepository.clearLocalStorage()
      
      return serverCart
    } catch (error) {
      return await this.httpRepository.getCurrentCart() || 
             Cart.create(null, null)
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
