import { createApp, App } from 'vue'
import SidebarCatalog from '../components/sidebar-catalog/SidebarCatalog.vue'
import { BaseInitializer } from '../../application/services/BaseInitializer'

export class SidebarInitializer extends BaseInitializer {
  private app: App | null = null

  protected async doInitialize(): Promise<void> {
    await this.mountSidebarCatalog()
  }

  protected async doCleanup(): Promise<void> {
    if (this.app) {
      this.app.unmount()
      this.app = null
    }
  }

  private async mountSidebarCatalog(): Promise<void> {
    const container = document.getElementById('sidebar-catalog-app')
    
    if (!container) {
      return
    }

    // Проверяем, не смонтировано ли уже приложение
    if (this.app) {
      return
    }

    // Проверяем, есть ли уже Vue приложение в контейнере
    if (container.innerHTML.trim() !== '') {
      return
    }

    try {
      // Создаем новое Vue приложение
      this.app = createApp(SidebarCatalog)
      
      // Монтируем приложение
      this.app.mount(container)
      
    } catch (error) {
      // Игнорируем ошибки инициализации
    }
  }


}
