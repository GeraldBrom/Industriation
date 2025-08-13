import { createApp } from 'vue'
import { ComponentInitializer } from './application/services/ComponentInitializer'
import { ShowcaseInitializer } from './presentation/services/ShowcaseInitializer'
import { createVueApp, registerComponent, mountApp } from './utils/vue'

// Создаем экземпляры сервисов
const componentInitializer = new ComponentInitializer()
const showcaseInitializer = new ShowcaseInitializer()

// Экспорты для внешнего использования
export {
  createVueApp,
  registerComponent,
  mountApp,
  createApp
}

// Экспорт функций инициализации
export function initializeVueComponents(): void {
  componentInitializer.initialize()
}

export function reinitializeVueComponents(): void {
  componentInitializer.reinitialize()
}

export function runShowcaseInit(): void {
  showcaseInitializer.initialize()
}

// Автоматическая инициализация Vue компонентов
document.addEventListener('DOMContentLoaded', initializeVueComponents)

// Автоматическая инициализация fallback слайдеров (интегрировано из init-showcase.ts)
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', runShowcaseInit)
} else {
  runShowcaseInit()
}
