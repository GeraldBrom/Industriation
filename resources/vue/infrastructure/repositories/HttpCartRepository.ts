import { CartRepository } from '../../domain/repositories/CartRepository.ts'
import { Cart } from '../../domain/entities/Cart.ts'
import { CartId } from '../../domain/value-objects/CartId.ts'
import { SessionId } from '../../domain/value-objects/SessionId.ts'

export class HttpCartRepository implements CartRepository {
  private readonly baseUrl = '/api/cart'

  private getCsrfToken(): string | null {
    // Сначала пробуем получить из meta тега
    const metaTag = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement
    if (metaTag && metaTag.content && metaTag.content.trim() !== '') {
      console.log('🔑 CSRF токен получен из meta тега:', metaTag.content.substring(0, 10) + '...')
      return metaTag.content.trim()
    }

    // Если не получилось, пробуем из window.appConfig
    if (window.appConfig && window.appConfig.csrfToken && window.appConfig.csrfToken.trim() !== '') {
      console.log('🔑 CSRF токен получен из appConfig:', window.appConfig.csrfToken.substring(0, 10) + '...')
      return window.appConfig.csrfToken.trim()
    }

    // Пробуем получить из Laravel Echo (если используется)
    const laravel_session = document.cookie.split('; ').find(row => row.startsWith('laravel_session='))
    if (laravel_session) {
      console.log('🔑 Найдена Laravel сессия, но CSRF токен недоступен')
    }

    console.error('❌ CSRF токен не найден ни в meta теге, ни в appConfig')
    console.log('🔍 Доступные meta теги:', Array.from(document.querySelectorAll('meta')).map(m => m.getAttribute('name')))
    console.log('🔍 window.appConfig:', window.appConfig)
    return null
  }

  async findById(id: CartId): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/${id.value}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      console.error('Ошибка при получении корзины по ID:', error)
      return null
    }
  }

  async findByUserId(userId: number): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/user/${userId}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      console.error('Ошибка при получении корзины пользователя:', error)
      return null
    }
  }

  async findBySessionId(sessionId: SessionId): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/session/${sessionId.value}`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      console.error('Ошибка при получении корзины по сессии:', error)
      return null
    }
  }

  async getCurrentCart(): Promise<Cart | null> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/`, 'GET')
      return response.data ? Cart.fromApiResponse(response.data) : null
    } catch (error) {
      console.error('Ошибка при получении текущей корзины:', error)
      return null
    }
  }

  async save(cart: Cart): Promise<Cart> {
    try {
      const method = cart.id ? 'PUT' : 'POST'
      const url = cart.id ? `${this.baseUrl}/${cart.id.value}` : this.baseUrl
      
      const response = await this.makeRequest(url, method, cart.toApiPayload())
      
      if (!response.success || !response.data) {
        throw new Error('Не удалось сохранить корзину')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      console.error('Ошибка при сохранении корзины:', error)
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
      console.error('Ошибка при добавлении товара в корзину:', error)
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
      console.error('Ошибка при обновлении количества:', error)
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
      console.error('Ошибка при удалении товара из корзины:', error)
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
      console.error('Ошибка при очистке корзины:', error)
      throw error
    }
  }

  async merge(): Promise<Cart> {
    try {
      const response = await this.makeRequest(`${this.baseUrl}/merge`, 'POST')
      
      if (!response.success || !response.data) {
        throw new Error(response.message || 'Не удалось объединить корзины')
      }
      
      return Cart.fromApiResponse(response.data)
    } catch (error) {
      console.error('Ошибка при объединении корзин:', error)
      throw error
    }
  }

  private async makeRequest(url: string, method: string, body?: any): Promise<any> {
    const headers: Record<string, string> = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    }

    // Добавляем CSRF токен для POST, PUT, DELETE запросов
    if (['POST', 'PUT', 'DELETE'].includes(method.toUpperCase())) {
      const csrfToken = this.getCsrfToken()
      if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken
        console.log('✅ CSRF токен добавлен в заголовки для', method, 'запроса')
      } else {
        console.error('❌ CSRF токен не найден для', method, 'запроса')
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
      
      // Если ошибка связана с CSRF токеном, попробуем обновить страницу
      if (response.status === 419 || (errorData.message && errorData.message.includes('CSRF'))) {
        console.error('🔄 CSRF токен истек, требуется обновление страницы')
        // Можно добавить автоматическое обновление токена здесь
        throw new Error('CSRF token mismatch.')
      }
      
      throw new Error(errorData.message || `HTTP ${response.status}: ${response.statusText}`)
    }

    return await response.json()
  }
}
