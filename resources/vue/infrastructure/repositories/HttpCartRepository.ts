import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartId } from '../../domain/value-objects/CartId.ts'
import { SessionId } from '../../domain/value-objects/SessionId.ts'

export class HttpCartRepository implements CartRepository {
  private readonly baseUrl = '/api/cart'

  private getCsrfToken(): string | null {
    const metaTag = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement
    if (metaTag && metaTag.content && metaTag.content.trim() !== '') {
      return metaTag.content.trim()
    }

    if (window.appConfig && window.appConfig.csrfToken && window.appConfig.csrfToken.trim() !== '') {
      return window.appConfig.csrfToken.trim()
    }

    return null
  }

  async findById(id: CartId): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/${id.value}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      return null
    }
  }

  async findByUserId(userId: number): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/user/${userId}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      return null
    }
  }

  async findBySessionId(sessionId: SessionId): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/session/${sessionId.value}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      return null
    }
  }

  async getCurrentCart(): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      return null
    }
  }

  async save(cart: Cart): Promise<Cart> {
    try {
      if (cart.id) {
        return cart
      }

      await this.clear()
      
      let serverCart: Cart | null = null
      for (const item of cart.items) {
        serverCart = await this.addItem(item.product.id, item.quantity)
      }
      
      if (!serverCart) {
        serverCart = await this.getCurrentCart()
      }
      
      return serverCart || cart
    } catch (error) {
      throw error
    }
  }

  async addItem(productId: number, quantity: number): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/items`, 'POST', {
        product_id: productId,
        quantity: quantity
      })
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось добавить товар в корзину')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      throw error
    }
  }

  async updateItemQuantity(productId: number, quantity: number): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/items/${productId}`, 'PUT', {
        quantity: quantity
      })
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось обновить количество')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      throw error
    }
  }

  async removeItem(productId: number): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/items/${productId}`, 'DELETE')
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось удалить товар из корзины')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      throw error
    }
  }

  async clear(): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/clear`, 'DELETE')
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось очистить корзину')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      throw error
    }
  }

  async merge(): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/merge`, 'POST')
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось объединить корзины')
      }
      
      const cart = Cart.fromApiResponse(response.data)
      return cart
    } catch (error) {
      throw error
    }
  }

  private async makeRequest(url: string, method: string, body?: any): Promise<any> {
    const headers: Record<string, string> = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    }

    // Добавляем session ID из localStorage для гостевых корзин
    const sessionId = localStorage.getItem('session_id')
    if (sessionId) {
      headers['X-Session-ID'] = sessionId
    }

    // Добавляем токен авторизации если он есть
    const authToken = localStorage.getItem('auth_token') || 
                      sessionStorage.getItem('auth_token')
    if (authToken) {
      headers['Authorization'] = `Bearer ${authToken}`
    }

    if (['POST', 'PUT', 'DELETE'].includes(method.toUpperCase())) {
      const csrfToken = this.getCsrfToken()
      if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken
      }
    }

    const options: RequestInit = {
      method,
      headers,
      credentials: 'include',
    }

    if (body && (method === 'POST' || method === 'PUT')) {
      options.body = JSON.stringify(body)
    }

    const response = await fetch(url, options)

    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}))
      
      if (response.status === 419 || (errorData.message && errorData.message.includes('CSRF'))) {
        throw new Error('CSRF token mismatch.')
      }
      
      throw new Error(errorData.message || `HTTP ${response.status}: ${response.statusText}`)
    }

    const responseData = await response.json()
    return responseData
  }
}
