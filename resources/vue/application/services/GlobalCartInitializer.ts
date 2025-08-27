import { useCartStore } from '../../stores/cartStore'
import { useCartSync } from '../../composables/useCartSync'

/**
 * Сервис для инициализации глобального состояния корзины
 * Загружает корзину при старте приложения и настраивает синхронизацию
 */
export class GlobalCartInitializer {
  private static instance: GlobalCartInitializer
  private isInitialized = false

  public static getInstance(): GlobalCartInitializer {
    if (!GlobalCartInitializer.instance) {
      GlobalCartInitializer.instance = new GlobalCartInitializer()
    }
    return GlobalCartInitializer.instance
  }

  /**
   * Инициализирует глобальное состояние корзины
   * Этот метод будет вызван после инициализации Vue компонентов
   */
  public async initialize(): Promise<void> {
    if (this.isInitialized) {
      return
    }

    try {
      // Используем статические импорты
      // Инициализируем синхронизацию между cartStore и globalCartState
      useCartSync()
      
      // Используем Pinia store для загрузки корзины
      const cartStore = useCartStore()
      await cartStore.fetchCart()
      
      this.isInitialized = true
    } catch (error) {
      console.error('GlobalCartInitializer: ошибка инициализации корзины:', error)
    }
  }

  /**
   * Сбрасывает состояние инициализации
   */
  public reset(): void {
    this.isInitialized = false
  }
}

export const globalCartInitializer = GlobalCartInitializer.getInstance()
