import { Product } from '../../domain/entities/Product.ts'

export class ProductApiService {
  private readonly baseUrl = '/api'

  /**
   * Получает данные товара по ID
   */
  async getProductById(productId: number): Promise<Product | null> {
    try {
      const url = `${this.baseUrl}/products/${productId}`
      console.log('🔍 Запрос товара:', url)
      
      const response = await fetch(url, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        credentials: 'include'
      })

      console.log('📡 Ответ сервера:', response.status, response.statusText)

      if (!response.ok) {
        const errorText = await response.text()
        console.warn(`Товар с ID ${productId} не найден на сервере (${response.status}):`, errorText)
        return null
      }

      const data = await response.json()
      console.log('📦 Данные товара с сервера:', data)
      
      if (data.success && data.data) {
        // Парсим данные из API каталога
        const productData = data.data
        console.log('🔍 Детальные данные товара:', {
          id: productData.id,
          name: productData.name,
          sku: productData.sku,
          price: productData.price,
          main_image: productData.main_image,
          image: productData.image,
          allFields: Object.keys(productData)
        })
        
        const product = new Product(
          productData.id,
          productData.name || `Fallback товар ${productId}`, // Добавляем fallback
          productData.sku || `SKU-${productId}`,
          parseFloat(productData.price) || 1000,
          productData.main_image || productData.image
        )
        console.log('✅ Создан объект товара:', {
          id: product.id,
          name: product.name,
          sku: product.sku,
          price: product.price
        })
        return product
      }

      console.log('❌ Не удалось создать товар из данных сервера. Структура ответа:', {
        success: data.success,
        hasData: !!data.data,
        message: data.message,
        fullResponse: data
      })
      return null
    } catch (error) {
      console.error('Ошибка при получении данных товара:', error)
      return null
    }
  }

  /**
   * Создает товар-заглушку с базовой ценой
   */
  createFallbackProduct(productId: number): Product {
    console.log('⚠️ Создаем заглушку для товара', productId)
    return new Product(
      productId,
      `Товар ${productId}`, // Заглушка только если не удалось получить с сервера
      `SKU-${productId}`,
      1000, // Базовая цена 1000 рублей
      undefined
    )
  }
}
