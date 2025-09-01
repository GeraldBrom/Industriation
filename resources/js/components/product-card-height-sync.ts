/**
 * Модуль для синхронизации высоты карточек товаров в ряду
 * 
 * Обеспечивает одинаковую высоту всех карточек в ряду:
 * - 412px по умолчанию
 * - 418px если хотя бы одна карточка в ряду имеет длинное название
 */

interface ProductCardHeightSyncConfig {
  /** Селекторы контейнеров с карточками товаров */
  containerSelectors: string[];
  /** Минимальная ширина карточки в CSS Grid */
  minCardWidth: number;
  /** Размер gap между карточками в пикселях */
  gap: number;
  /** Максимальная допустимая высота названия товара */
  maxAllowedNameHeight: number;
  /** Задержка для debouncing при resize */
  resizeDebounceDelay: number;
  /** Задержка для синхронизации при добавлении новых элементов */
  mutationSyncDelay: number;
  /** Включить отладочные логи */
  debug: boolean;
}

class ProductCardHeightSync {
  private config: ProductCardHeightSyncConfig;
  private resizeTimeout: number | null = null;
  private mutationObserver: MutationObserver | null = null;
  private initialized = false;

  constructor(config: Partial<ProductCardHeightSyncConfig> = {}) {
    this.config = {
      containerSelectors: ['.catalog-products-grid', '.products-grid', '.product-list'],
      minCardWidth: 254, // minmax(254px, 1fr) из CSS Grid
      gap: 24, // 1.5rem = 24px
      maxAllowedNameHeight: 70,
      resizeDebounceDelay: 250,
      mutationSyncDelay: 100,
      debug: false,
      ...config
    };
  }

  /**
   * Инициализация модуля синхронизации высоты карточек
   */
  public init(): void {
    if (this.initialized) {
      if (this.config.debug) {
        console.warn('[ProductCardHeightSync] Модуль уже инициализирован');
      }
      return;
    }

    this.initialized = true;

    if (this.config.debug) {
      console.log('[ProductCardHeightSync] Инициализация модуля');
    }

    // Запускаем синхронизацию после загрузки DOM
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => this.synchronizeCardHeights(), this.config.mutationSyncDelay);
      });
    } else {
      setTimeout(() => this.synchronizeCardHeights(), this.config.mutationSyncDelay);
    }

    // Настраиваем обработчик изменения размера окна
    this.setupResizeHandler();

    // Настраиваем наблюдатель за изменениями DOM
    this.setupMutationObserver();
  }

  /**
   * Основная функция синхронизации высоты карточек в ряду
   */
  private synchronizeCardHeights(): void {
    const cardContainers = document.querySelectorAll<HTMLElement>(
      this.config.containerSelectors.join(', ')
    );

    if (this.config.debug) {
      console.log(`[ProductCardHeightSync] Найдено контейнеров: ${cardContainers.length}`);
    }

    cardContainers.forEach((container, containerIndex) => {
      const cards = container.querySelectorAll<HTMLElement>('.product-card');
      
      if (cards.length === 0) {
        if (this.config.debug) {
          console.log(`[ProductCardHeightSync] Контейнер ${containerIndex}: карточки не найдены`);
        }
        return;
      }

      // Рассчитываем количество карточек в ряду для CSS Grid
      const cardsPerRow = this.calculateCardsPerRow(container);

      if (this.config.debug) {
        console.log(`[ProductCardHeightSync] Контейнер ${containerIndex}: ширина=${container.offsetWidth}px, карточек в ряду=${cardsPerRow}`);
      }

      // Группируем карточки по рядам и синхронизируем высоту
      this.processCardRows(cards, cardsPerRow);
    });
  }

  /**
   * Рассчитывает количество карточек в ряду для CSS Grid
   */
  private calculateCardsPerRow(container: HTMLElement): number {
    const containerWidth = container.offsetWidth;
    return Math.floor((containerWidth + this.config.gap) / (this.config.minCardWidth + this.config.gap));
  }

  /**
   * Обрабатывает карточки по рядам и применяет синхронизацию высоты
   */
  private processCardRows(cards: NodeListOf<HTMLElement>, cardsPerRow: number): void {
    for (let i = 0; i < cards.length; i += cardsPerRow) {
      const rowCards = Array.from(cards).slice(i, i + cardsPerRow);
      const needsExtendedHeight = this.checkIfRowNeedsExtendedHeight(rowCards);

      // Применяем или убираем класс расширенной высоты
      rowCards.forEach(card => {
        if (needsExtendedHeight) {
          card.classList.add('product-card--extended-height');
        } else {
          card.classList.remove('product-card--extended-height');
        }
      });

      if (this.config.debug && needsExtendedHeight) {
        console.log(`[ProductCardHeightSync] Применена расширенная высота для ряда начиная с индекса: ${i}`);
      }
    }
  }

  /**
   * Проверяет, нужна ли расширенная высота для ряда карточек
   */
  private checkIfRowNeedsExtendedHeight(rowCards: HTMLElement[]): boolean {
    return rowCards.some(card => {
      const productName = card.querySelector<HTMLElement>('.product-name');
      if (!productName) return false;

      // Временно убираем ограничение высоты для точного измерения
      const originalHeight = productName.style.height;
      productName.style.height = 'auto';

      const nameHeight = productName.scrollHeight;

      // Возвращаем исходную высоту
      productName.style.height = originalHeight;

      if (this.config.debug) {
        const productText = productName.textContent?.substring(0, 30) || 'Без названия';
        console.log(`[ProductCardHeightSync] Товар: "${productText}", высота: ${nameHeight}px, макс: ${this.config.maxAllowedNameHeight}px`);
      }

      return nameHeight > this.config.maxAllowedNameHeight;
    });
  }

  /**
   * Настраивает обработчик изменения размера окна
   */
  private setupResizeHandler(): void {
    window.addEventListener('resize', () => {
      if (this.resizeTimeout) {
        clearTimeout(this.resizeTimeout);
      }
      
      this.resizeTimeout = window.setTimeout(() => {
        if (this.config.debug) {
          console.log('[ProductCardHeightSync] Пересинхронизация после изменения размера окна');
        }
        this.synchronizeCardHeights();
      }, this.config.resizeDebounceDelay);
    });
  }

  /**
   * Настраивает наблюдатель за изменениями DOM
   */
  private setupMutationObserver(): void {
    this.mutationObserver = new MutationObserver((mutations) => {
      let shouldSync = false;

      mutations.forEach((mutation) => {
        if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
              const element = node as Element;
              if (
                element.classList?.contains('product-card') ||
                element.querySelector?.('.product-card')
              ) {
                shouldSync = true;
              }
            }
          });
        }
      });

      if (shouldSync) {
        if (this.config.debug) {
          console.log('[ProductCardHeightSync] Обнаружены новые карточки, запуск синхронизации');
        }
        setTimeout(() => this.synchronizeCardHeights(), this.config.mutationSyncDelay);
      }
    });

    // Наблюдаем за изменениями в DOM
    this.mutationObserver.observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  /**
   * Принудительная синхронизация высоты карточек
   */
  public forceSynchronize(): void {
    if (this.config.debug) {
      console.log('[ProductCardHeightSync] Принудительная синхронизация');
    }
    this.synchronizeCardHeights();
  }

  /**
   * Уничтожение модуля и очистка ресурсов
   */
  public destroy(): void {
    if (this.resizeTimeout) {
      clearTimeout(this.resizeTimeout);
      this.resizeTimeout = null;
    }

    if (this.mutationObserver) {
      this.mutationObserver.disconnect();
      this.mutationObserver = null;
    }

    this.initialized = false;

    if (this.config.debug) {
      console.log('[ProductCardHeightSync] Модуль уничтожен');
    }
  }

  /**
   * Обновление конфигурации
   */
  public updateConfig(newConfig: Partial<ProductCardHeightSyncConfig>): void {
    this.config = { ...this.config, ...newConfig };
    
    if (this.config.debug) {
      console.log('[ProductCardHeightSync] Конфигурация обновлена', this.config);
    }
  }
}

// Создаем глобальный экземпляр
const productCardHeightSync = new ProductCardHeightSync({
  debug: process.env.NODE_ENV === 'development'
});

// Автоматическая инициализация при загрузке модуля
productCardHeightSync.init();

// Экспортируем для использования в других модулях
export default productCardHeightSync;
export { ProductCardHeightSync, type ProductCardHeightSyncConfig };
