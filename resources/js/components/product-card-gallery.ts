/**
 * Модуль для управления галереей изображений в карточках товаров
 * 
 * Обеспечивает:
 * - Переключение изображений при наведении на зоны
 * - Клик по индикаторам (точкам) для смены изображения
 * - Возврат к первому изображению при уходе мыши с карточки
 */

interface ProductCardGalleryConfig {
  /** Селектор для поиска галерей */
  gallerySelector: string;
  /** Селектор изображения в карточке */
  imageSelector: string;
  /** Селектор зон наведения */
  zoneSelector: string;
  /** Селектор точек-индикаторов */
  dotSelector: string;
  /** Селектор карточки товара */
  cardSelector: string;
  /** Класс активной точки */
  activeDotClass: string;
  /** Включить отладочные логи */
  debug: boolean;
}

interface GalleryInstance {
  gallery: HTMLElement;
  img: HTMLImageElement;
  zones: NodeListOf<HTMLElement>;
  dots: NodeListOf<HTMLElement>;
  currentImageIndex: number;
  productId: string;
}

class ProductCardGallery {
  private config: ProductCardGalleryConfig;
  private galleries: Map<string, GalleryInstance> = new Map();
  private mutationObserver: MutationObserver | null = null;
  private initialized = false;

  constructor(config: Partial<ProductCardGalleryConfig> = {}) {
    this.config = {
      gallerySelector: '[data-product-gallery]',
      imageSelector: '.product-card__img',
      zoneSelector: '.product-gallery__zone',
      dotSelector: '.product-gallery__dot',
      cardSelector: '.product-card',
      activeDotClass: 'product-gallery__dot--active',
      debug: false,
      ...config
    };
  }

  /**
   * Инициализация модуля галереи карточек
   */
  public init(): void {
    if (this.initialized) {
      if (this.config.debug) {
        console.warn('[ProductCardGallery] Модуль уже инициализирован');
      }
      return;
    }

    this.initialized = true;

    if (this.config.debug) {
      console.log('[ProductCardGallery] Инициализация модуля');
    }

    // Инициализируем существующие галереи
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        this.initializeGalleries();
        this.setupMutationObserver();
      });
    } else {
      this.initializeGalleries();
      this.setupMutationObserver();
    }
  }

  /**
   * Инициализация всех галерей на странице
   */
  private initializeGalleries(): void {
    const galleries = document.querySelectorAll<HTMLElement>(this.config.gallerySelector);
    
    if (this.config.debug) {
      console.log(`[ProductCardGallery] Найдено галерей: ${galleries.length}`);
    }

    galleries.forEach(gallery => {
      this.initializeGallery(gallery);
    });
  }

  /**
   * Инициализация отдельной галереи
   */
  private initializeGallery(gallery: HTMLElement): void {
    const productId = gallery.getAttribute('data-product-gallery');
    if (!productId) {
      if (this.config.debug) {
        console.warn('[ProductCardGallery] Галерея без data-product-gallery атрибута');
      }
      return;
    }

    // Проверяем, не инициализирована ли уже эта галерея
    if (this.galleries.has(productId)) {
      if (this.config.debug) {
        console.log(`[ProductCardGallery] Галерея ${productId} уже инициализирована`);
      }
      return;
    }

    const img = gallery.querySelector<HTMLImageElement>(this.config.imageSelector);
    const zones = gallery.querySelectorAll<HTMLElement>(this.config.zoneSelector);
    
    if (!img || zones.length === 0) {
      if (this.config.debug) {
        console.log(`[ProductCardGallery] Галерея ${productId}: недостаточно элементов для инициализации`);
      }
      return;
    }

    // Ищем точки в родительском элементе галереи
    const dots = gallery.parentElement?.querySelectorAll<HTMLElement>(this.config.dotSelector) || 
                 document.querySelectorAll<HTMLElement>(`${this.config.dotSelector}[data-image-index]`);

    const galleryInstance: GalleryInstance = {
      gallery,
      img,
      zones,
      dots,
      currentImageIndex: 0,
      productId
    };

    // Сохраняем экземпляр галереи
    this.galleries.set(productId, galleryInstance);

    // Настраиваем обработчики событий
    this.setupGalleryEvents(galleryInstance);

    if (this.config.debug) {
      console.log(`[ProductCardGallery] Галерея ${productId} инициализирована (зон: ${zones.length}, точек: ${dots.length})`);
    }
  }

  /**
   * Настройка обработчиков событий для галереи
   */
  private setupGalleryEvents(instance: GalleryInstance): void {
    const { gallery, zones, dots, productId } = instance;

    // Обработчики наведения на зоны
    zones.forEach((zone, index) => {
      zone.addEventListener('mouseenter', () => {
        this.changeImage(productId, index);
      });
    });

    // Обработчики клика на точки
    dots.forEach((dot, index) => {
      dot.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.changeImage(productId, index);
      });
    });

    // Возврат к первому изображению при уходе мыши с карточки
    const card = gallery.closest<HTMLElement>(this.config.cardSelector);
    if (card) {
      card.addEventListener('mouseleave', () => {
        this.changeImage(productId, 0);
      });
    }
  }

  /**
   * Смена изображения в галерее
   */
  private changeImage(productId: string, index: number): void {
    const instance = this.galleries.get(productId);
    if (!instance) {
      if (this.config.debug) {
        console.warn(`[ProductCardGallery] Галерея ${productId} не найдена`);
      }
      return;
    }

    const { img, zones, dots, currentImageIndex } = instance;

    // Проверяем, что индекс изменился
    if (index === currentImageIndex) {
      return;
    }

    // Проверяем, что зона существует
    const zone = zones[index];
    if (!zone) {
      if (this.config.debug) {
        console.warn(`[ProductCardGallery] Зона с индексом ${index} не найдена в галерее ${productId}`);
      }
      return;
    }

    const newImageUrl = zone.dataset.imageUrl;
    if (!newImageUrl) {
      if (this.config.debug) {
        console.warn(`[ProductCardGallery] URL изображения не найден для зоны ${index} в галерее ${productId}`);
      }
      return;
    }

    // Обновляем изображение
    img.src = newImageUrl;
    img.dataset.currentImage = index.toString();

    // Обновляем активную точку
    dots.forEach((dot, i) => {
      dot.classList.toggle(this.config.activeDotClass, i === index);
    });

    // Обновляем текущий индекс
    instance.currentImageIndex = index;

    if (this.config.debug) {
      console.log(`[ProductCardGallery] Галерея ${productId}: изображение изменено на индекс ${index}`);
    }
  }

  /**
   * Настройка наблюдателя за изменениями DOM
   */
  private setupMutationObserver(): void {
    this.mutationObserver = new MutationObserver((mutations) => {
      let hasNewGalleries = false;

      mutations.forEach((mutation) => {
        if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
              const element = node as Element;
              
              // Проверяем, добавлена ли новая галерея
              if (element.matches?.(this.config.gallerySelector)) {
                hasNewGalleries = true;
              } else if (element.querySelector?.(this.config.gallerySelector)) {
                hasNewGalleries = true;
              }
            }
          });
        }
      });

      if (hasNewGalleries) {
        if (this.config.debug) {
          console.log('[ProductCardGallery] Обнаружены новые галереи, инициализация...');
        }
        setTimeout(() => this.initializeGalleries(), 50);
      }
    });

    // Наблюдаем за изменениями в DOM
    this.mutationObserver.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  /**
   * Принудительная инициализация всех галерей
   */
  public reinitialize(): void {
    if (this.config.debug) {
      console.log('[ProductCardGallery] Принудительная реинициализация');
    }
    this.initializeGalleries();
  }

  /**
   * Получение информации о галерее
   */
  public getGalleryInfo(productId: string): GalleryInstance | null {
    return this.galleries.get(productId) || null;
  }

  /**
   * Программная смена изображения
   */
  public setImage(productId: string, index: number): void {
    this.changeImage(productId, index);
  }

  /**
   * Получение текущего индекса изображения
   */
  public getCurrentImageIndex(productId: string): number {
    const instance = this.galleries.get(productId);
    return instance ? instance.currentImageIndex : 0;
  }

  /**
   * Уничтожение модуля и очистка ресурсов
   */
  public destroy(): void {
    if (this.mutationObserver) {
      this.mutationObserver.disconnect();
      this.mutationObserver = null;
    }

    this.galleries.clear();
    this.initialized = false;

    if (this.config.debug) {
      console.log('[ProductCardGallery] Модуль уничтожен');
    }
  }

  /**
   * Обновление конфигурации
   */
  public updateConfig(newConfig: Partial<ProductCardGalleryConfig>): void {
    this.config = { ...this.config, ...newConfig };
    
    if (this.config.debug) {
      console.log('[ProductCardGallery] Конфигурация обновлена', this.config);
    }
  }

  /**
   * Получение статистики галерей
   */
  public getStats(): { totalGalleries: number; galleryIds: string[] } {
    return {
      totalGalleries: this.galleries.size,
      galleryIds: Array.from(this.galleries.keys())
    };
  }
}

// Создаем глобальный экземпляр
const productCardGallery = new ProductCardGallery({
  debug: process.env.NODE_ENV === 'development'
});

// Автоматическая инициализация при загрузке модуля
productCardGallery.init();

// Экспортируем для использования в других модулях
export default productCardGallery;
export { ProductCardGallery, type ProductCardGalleryConfig, type GalleryInstance };
