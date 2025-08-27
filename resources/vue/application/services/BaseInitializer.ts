export abstract class BaseInitializer {
  protected isInitialized: boolean = false
  protected initializationPromise: Promise<void> | null = null

  /**
   * Абстрактный метод для инициализации компонентов
   */
  protected abstract doInitialize(): Promise<void> | void

  /**
   * Абстрактный метод для очистки компонентов
   */
  protected abstract doCleanup(): Promise<void> | void

  /**
   * Безопасная инициализация с проверкой состояния
   */
  public async initialize(): Promise<void> {
    if (this.isInitialized) {
      return
    }

    if (this.initializationPromise) {
      return this.initializationPromise
    }

    this.initializationPromise = this.performInitialization()
    return this.initializationPromise
  }

  private async performInitialization(): Promise<void> {
    try {
      await this.doInitialize()
      this.isInitialized = true
    } catch (error) {
      console.error(`${this.constructor.name}: ошибка инициализации:`, error)
      throw error
    } finally {
      this.initializationPromise = null
    }
  }

  /**
   * Безопасная очистка с проверкой состояния
   */
  public async cleanup(): Promise<void> {
    if (!this.isInitialized) {
      return
    }

    try {
      await this.doCleanup()
      this.isInitialized = false
    } catch (error) {
      console.error(`${this.constructor.name}: ошибка очистки:`, error)
      throw error
    }
  }

  /**
   * Переинициализация компонентов
   */
  public async reinitialize(): Promise<void> {
    await this.cleanup()
    await this.initialize()
  }

  /**
   * Проверка состояния инициализации
   */
  public getIsInitialized(): boolean {
    return this.isInitialized
  }
}
