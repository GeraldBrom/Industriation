import { createPinia } from 'pinia'

// Создаем глобальный экземпляр Pinia
export const globalPinia = createPinia()

// Экспортируем функцию для получения глобального экземпляра
export function getGlobalPinia() {
  return globalPinia
}
