import { useCartStore } from '../stores/cartStore.ts'
import { useAuthStore } from '../stores/authStore.ts'
import { watch } from 'vue'

/**
 * Composable для автоматической синхронизации корзины при изменении статуса авторизации
 */
export function useCartSync() {
  const cartStore = useCartStore()
  const authStore = useAuthStore()

  /**
   * Инициализация автоматической синхронизации
   */
  const initAutoSync = () => {
    // Отслеживаем изменения статуса авторизации
    watch(
      () => authStore.isAuthenticated,
      async (isAuthenticated, wasAuthenticated) => {
        if (isAuthenticated && !wasAuthenticated) {
          // Пользователь авторизовался - синхронизируем корзину
          console.log('Пользователь авторизовался, синхронизируем корзину...')
          await cartStore.syncCartOnLogin()
        } else if (!isAuthenticated && wasAuthenticated) {
          // Пользователь вышел - переключаемся на localStorage
          console.log('Пользователь вышел, переключаемся на localStorage...')
          await cartStore.syncCartOnLogout()
        }
      },
      { immediate: false }
    )
  }

  /**
   * Ручная синхронизация при входе
   */
  const syncOnLogin = async (): Promise<boolean> => {
    try {
      const success = await cartStore.syncCartOnLogin()
      if (success) {
        console.log('Корзина успешно синхронизирована при входе')
      }
      return success
    } catch (error) {
      console.error('Ошибка синхронизации при входе:', error)
      return false
    }
  }

  /**
   * Ручная синхронизация при выходе
   */
  const syncOnLogout = async (): Promise<boolean> => {
    try {
      const success = await cartStore.syncCartOnLogout()
      if (success) {
        console.log('Корзина успешно переключена на localStorage при выходе')
      }
      return success
    } catch (error) {
      console.error('Ошибка при переключении на localStorage:', error)
      return false
    }
  }

  /**
   * Получить текущий режим работы корзины
   */
  const getCurrentMode = (): 'http' | 'localStorage' => {
    return cartStore.getCurrentMode()
  }

  /**
   * Проверить, нужна ли синхронизация
   */
  const needsSync = (): boolean => {
    const isAuthenticated = authStore.isAuthenticated
    const currentMode = getCurrentMode()
    
    return (isAuthenticated && currentMode === 'localStorage') ||
           (!isAuthenticated && currentMode === 'http')
  }

  return {
    initAutoSync,
    syncOnLogin,
    syncOnLogout,
    getCurrentMode,
    needsSync
  }
}
