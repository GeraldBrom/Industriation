import { Product } from '../../domain/entities/Product.ts'

export class ProductApiService {
  private readonly baseUrl = '/api'

  /**
   * Получает данные товара по ID
   */
  async getProductById(productId: number): Promise<Product | null> {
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
}
