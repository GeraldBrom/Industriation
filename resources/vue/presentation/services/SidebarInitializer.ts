import { createApp, App } from 'vue'
import SidebarCatalog from '../components/sidebar-catalog/SidebarCatalog.vue'

export class SidebarInitializer {
  private app: App | null = null

  public initialize(): void {
    this.mountSidebarCatalog()
  }

  private mountSidebarCatalog(): void {
    const container = document.getElementById('sidebar-catalog-app')
    
    if (!container) {
      console.warn('Контейнер #sidebar-catalog-app не найден')
      return
    }

    // Проверяем, не смонтировано ли уже приложение
    if (this.app) {
      console.log('Сайдбар каталога уже инициализирован')
      return
    }

    // Проверяем, есть ли уже Vue приложение в контейнере
    if (container.innerHTML.trim() !== '') {
      console.log('Контейнер уже содержит Vue приложение')
      return
    }

    try {
      // Создаем новое Vue приложение
      this.app = createApp(SidebarCatalog)
      
      // Монтируем приложение
      this.app.mount(container)
      
      console.log('Сайдбар каталога успешно инициализирован')
    } catch (error) {
      console.error('Ошибка при инициализации сайдбара каталога:', error)
    }
  }

  public cleanup(): void {
    if (this.app) {
      this.app.unmount()
      this.app = null
    }
  }
}
