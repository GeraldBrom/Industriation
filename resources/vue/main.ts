import { createApp } from 'vue'
import { ComponentInitializer } from './application/services/ComponentInitializer'
import { ShowcaseInitializer } from './presentation/services/ShowcaseInitializer'
import { CartInitializer } from './presentation/services/CartInitializer'
import { globalCartInitializer } from './application/services/GlobalCartInitializer'
import SearchInitializer from './presentation/services/SearchInitializer'
import { createVueApp, registerComponent, mountApp } from './utils/vue'

// Создаем экземпляры сервисов
const componentInitializer = new ComponentInitializer()
const showcaseInitializer = new ShowcaseInitializer()
const cartInitializer = CartInitializer.getInstance()

// Флаг для предотвращения множественной инициализации
let isInitializing = false
let isInitialized = false

// Экспорты для внешнего использования
export {
  createVueApp,
  registerComponent,
  mountApp,
  createApp
}

// Экспорт функций инициализации
export async function initializeVueComponents(): Promise<void> {
  await componentInitializer.initialize()
}

export async function reinitializeVueComponents(): Promise<void> {
  await componentInitializer.reinitialize()
}

export async function runShowcaseInit(): Promise<void> {
  await showcaseInitializer.initialize()
}

export async function initializeCart(): Promise<void> {
  await cartInitializer.initAll()
}

export async function initializeSearch(): Promise<void> {
  SearchInitializer.autoInit()
}

export async function cleanupCart(): Promise<void> {
  await cartInitializer.cleanup()
}

export async function cleanupAllComponents(): Promise<void> {
  // Очищаем все компоненты параллельно
  await Promise.all([
    componentInitializer.cleanup(),
    cartInitializer.cleanup(),
    showcaseInitializer.cleanup()
  ])
  
  // Сбрасываем состояние глобального инициализатора корзины
  globalCartInitializer.reset()
  
  isInitialized = false
}

// Единая точка инициализации всех компонентов
export async function initializeAllComponents(): Promise<void> {
  if (isInitializing || isInitialized) {
    return
  }

  isInitializing = true
  
  try {
    // Сначала инициализируем все Vue компоненты (включая Pinia)
    await Promise.all([
      initializeVueComponents(),
      runShowcaseInit(),
      initializeCart(),
      initializeSearch()
    ])
    
    // Затем инициализируем authStore (после создания Pinia)
    await componentInitializer.initializeAuthStore()
    
    // Затем инициализируем глобальное состояние корзины (после Pinia)
    await globalCartInitializer.initialize()
    
    isInitialized = true
  } catch (error) {
    console.error('Ошибка при инициализации компонентов:', error)
  } finally {
    isInitializing = false
  }
}

// Единый обработчик DOMContentLoaded
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeAllComponents, { once: true })
} else {
  // DOM уже загружен, инициализируем сразу
  initializeAllComponents()
}

// Обработка hot reload в development режиме
if ((import.meta as any).hot) {
  (import.meta as any).hot.accept(async () => {
    await cleanupAllComponents()
    // Переинициализируем после небольшой задержки
    setTimeout(initializeAllComponents, 100)
  })
}

// Экспортируем функции в глобальную область видимости для использования в Blade шаблонах
if (typeof window !== 'undefined') {
  (window as any).initializeAllComponents = initializeAllComponents;
  (window as any).cleanupAllComponents = cleanupAllComponents;
  (window as any).initializeVueComponents = initializeVueComponents;
  (window as any).reinitializeVueComponents = reinitializeVueComponents;
}
