import { Product } from '../../domain/entities/Product.ts'

export class ProductApiService {
  private readonly baseUrl = '/api'
  private readonly cache = new Map<number, { product: Product | null; timestamp: number }>()
  private readonly cacheDuration = 5 * 60 * 1000 // 5 минут
  private readonly pendingRequests = new Map<number, Promise<Product | null>>()
  private static instance: ProductApiService | null = null

  // Singleton pattern для глобального кэша
  static getInstance(): ProductApiService {
    if (!ProductApiService.instance) {
      ProductApiService.instance = new ProductApiService()
    }
    return ProductApiService.instance
  }

  /**
   * Получает данные товара по ID с кэшированием
   */
  async getProductById(productId: number): Promise<Product | null> {
    // Проверяем кэш
    const cached = this.cache.get(productId)
    if (cached && Date.now() - cached.timestamp < this.cacheDuration) {
      return cached.product
    }

    // Проверяем, не выполняется ли уже запрос
    if (this.pendingRequests.has(productId)) {
      return this.pendingRequests.get(productId)!
    }

    // Создаем промис для запроса
    const requestPromise = this.fetchProduct(productId)
    this.pendingRequests.set(productId, requestPromise)

    try {
      const product = await requestPromise

      // Сохраняем в кэш
      this.cache.set(productId, {
        product,
        timestamp: Date.now()
      })

      return product
    } finally {
      // Удаляем из pending requests
      this.pendingRequests.delete(productId)
    }
  }

  private async fetchProduct(productId: number): Promise<Product | null> {
    try {
      const url = `${this.baseUrl}/products/${productId}`

      const response = await fetch(url, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        credentials: 'include'
      })

      if (!response.ok) {
        const errorText = await response.text()
        console.warn(`Товар с ID ${productId} не найден на сервере (${response.status}):`, errorText)
        return null
      }

      const data = await response.json()

      if (data.success && data.data) {
        // Парсим данные из API каталога
        const productData = data.data

        const product = new Product(
          productData.id,
          productData.name || `Fallback товар ${productId}`, // Добавляем fallback
          productData.sku || `SKU-${productId}`,
          parseFloat(productData.price) || 0, // 0 означает "под заказ"
          productData.main_image || productData.image
        )
        return product
      }

      return null
    } catch (error) {
      console.error('Ошибка при получении данных товара:', error)
      return null
    }
  }

  /**
   * Получает данные нескольких товаров с оптимизированным кэшированием
   */
  async getProductsByIds(productIds: number[]): Promise<Map<number, Product | null>> {
    const result = new Map<number, Product | null>()
    const uncachedIds: number[] = []

    // Проверяем кэш для каждого ID
    for (const id of productIds) {
      const cached = this.cache.get(id)
      if (cached && Date.now() - cached.timestamp < this.cacheDuration) {
        result.set(id, cached.product)
      } else {
        uncachedIds.push(id)
      }
    }

    // Если все товары есть в кэше, возвращаем результат
    if (uncachedIds.length === 0) {
      return result
    }

    // Используем Promise.all для параллельных запросов с лимитом
    const BATCH_SIZE = 3 // Ограничиваем количество одновременных запросов

    for (let i = 0; i < uncachedIds.length; i += BATCH_SIZE) {
      const batch = uncachedIds.slice(i, i + BATCH_SIZE)

      try {
        const promises = batch.map(id => this.getProductById(id))
        const products = await Promise.all(promises)

        batch.forEach((id, index) => {
          result.set(id, products[index])
        })
      } catch (error) {
        console.error('Ошибка при получении batch товаров:', error)

        // Fallback: получаем по одному
        for (const id of batch) {
          try {
            const product = await this.getProductById(id)
            result.set(id, product)
          } catch (err) {
            console.error(`Ошибка получения товара ${id}:`, err)
            result.set(id, null)
          }
        }
      }
    }

    return result
  }

  /**
   * Создает товар-заглушку с нулевой ценой (под заказ)
   */
  createFallbackProduct(productId: number): Product {
    return new Product(
      productId,
      `Товар ${productId}`, // Заглушка только если не удалось получить с сервера
      `SKU-${productId}`,
      0, // 0 означает "под заказ"
      undefined
    )
  }

  /**
   * Очистка кэша
   */
  clearCache(): void {
    this.cache.clear()
  }

  /**
   * Удаление из кэша старых записей
   */
  cleanupCache(): void {
    const now = Date.now()
    for (const [id, cached] of this.cache.entries()) {
      if (now - cached.timestamp > this.cacheDuration) {
        this.cache.delete(id)
      }
    }
  }
}
