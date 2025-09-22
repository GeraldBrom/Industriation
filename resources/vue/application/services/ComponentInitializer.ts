import { cleanupExistingHooks, cleanupModalHandlers } from '../../utils/dom'
import { SliderInitializer } from '../../presentation/services/SliderInitializer'
import { ButtonInitializer } from '../../presentation/services/ButtonInitializer'
import { ModalInitializer } from '../../presentation/services/ModalInitializer'
import { SidebarInitializer } from '../../presentation/services/SidebarInitializer'
import { CartCounterInitializer } from '../../presentation/services/CartCounterInitializer'
import { WishlistCounterInitializer } from '../../presentation/services/WishlistCounterInitializer'
import { WishlistDropdownInitializer } from '../../presentation/services/WishlistDropdownInitializer'
import { CartDropdownInitializer } from '../../presentation/services/CartDropdownInitializer'
import { CompareCounterInitializer } from '../../presentation/services/CompareCounterInitializer'
import { CompareDropdownInitializer } from '../../presentation/services/CompareDropdownInitializer'
import { DeliveryCardInitializer } from '../../presentation/services/DeliveryCardInitializer'
import { CatalogFiltersInitializer } from '../../presentation/services/CatalogFiltersInitializer'
import { BaseInitializer } from './BaseInitializer'
import { useAuthStore } from '../../stores/authStore'
import { useWishlistStore } from '../../stores/wishlistStore'
import { useCompareStore } from '../../stores/compareStore'

export class ComponentInitializer extends BaseInitializer {
  private sliderInitializer: SliderInitializer
  private buttonInitializer: ButtonInitializer
  private modalInitializer: ModalInitializer
  private sidebarInitializer: SidebarInitializer
  private cartCounterInitializer: CartCounterInitializer
  private wishlistCounterInitializer: WishlistCounterInitializer
  private wishlistDropdownInitializer: WishlistDropdownInitializer
  private cartDropdownInitializer: CartDropdownInitializer
  private compareCounterInitializer: CompareCounterInitializer
  private compareDropdownInitializer: CompareDropdownInitializer
  private deliveryCardInitializer: DeliveryCardInitializer
  private catalogFiltersInitializer: CatalogFiltersInitializer

  constructor() {
    super()
    this.sliderInitializer = new SliderInitializer()
    this.buttonInitializer = new ButtonInitializer()
    this.modalInitializer = new ModalInitializer()
    this.sidebarInitializer = new SidebarInitializer()
    this.cartCounterInitializer = new CartCounterInitializer()
    this.wishlistCounterInitializer = new WishlistCounterInitializer()
    this.wishlistDropdownInitializer = new WishlistDropdownInitializer()
    this.cartDropdownInitializer = new CartDropdownInitializer()
    this.compareCounterInitializer = new CompareCounterInitializer()
    this.compareDropdownInitializer = new CompareDropdownInitializer()
    this.deliveryCardInitializer = new DeliveryCardInitializer()
    this.catalogFiltersInitializer = new CatalogFiltersInitializer()
  }

  protected async doInitialize(): Promise<void> {
    cleanupExistingHooks()
    
    // Инициализируем все компоненты параллельно
    await Promise.all([
      this.sliderInitializer.initialize(),
      this.buttonInitializer.initialize(),
      this.modalInitializer.initialize(),
      this.sidebarInitializer.initialize(),
      this.cartCounterInitializer.initialize(),
      this.wishlistCounterInitializer.initialize(),
      this.wishlistDropdownInitializer.initialize(),
      this.cartDropdownInitializer.initialize(),
      this.compareCounterInitializer.initialize(),
      this.compareDropdownInitializer.initialize(),
      this.deliveryCardInitializer.initialize(),
      this.catalogFiltersInitializer.initialize()
    ])
  }

  // Отдельный метод для инициализации authStore после создания Pinia
  async initializeAuthStore(): Promise<void> {
    try {
      const authStore = useAuthStore()
      await authStore.fetchUser()

      // Инициализируем stores после авторизации
      await this.initializeStores()
    } catch (error) {
      console.log('Пользователь не авторизован или ошибка инициализации authStore:', error)

      // Все равно инициализируем stores для гостей
      await this.initializeStores()
    }
  }

  // Глобальная инициализация stores
  private async initializeStores(): Promise<void> {
    try {
      const wishlistStore = useWishlistStore()
      const compareStore = useCompareStore()

      // Инициализируем stores параллельно, но только если они не инициализированы
      await Promise.all([
        !wishlistStore.isInitialized ? wishlistStore.initWishlist() : Promise.resolve(),
        !compareStore.isInitialized ? compareStore.initCompare() : Promise.resolve()
      ])

      console.log('Глобальная инициализация stores завершена')
    } catch (error) {
      console.error('Ошибка инициализации stores:', error)
    }
  }

  protected async doCleanup(): Promise<void> {
    cleanupModalHandlers()
    
    // Очищаем все инициализаторы параллельно
    await Promise.all([
      this.sliderInitializer.cleanup(),
      this.buttonInitializer.cleanup(),
      this.modalInitializer.cleanup(),
      this.sidebarInitializer.cleanup(),
      this.cartCounterInitializer.cleanup(),
      this.wishlistCounterInitializer.cleanup(),
      this.wishlistDropdownInitializer.cleanup(),
      this.cartDropdownInitializer.cleanup(),
      this.compareCounterInitializer.cleanup(),
      this.compareDropdownInitializer.cleanup(),
      this.deliveryCardInitializer.cleanup(),
      this.catalogFiltersInitializer.cleanup()
    ])
  }
}
