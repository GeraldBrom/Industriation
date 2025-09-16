import { getProductImageUrl } from '../../utils/images'

/**
 * Специализированный класс для обновления списка товаров
 */
export class FilterProductUpdater {
    /**
     * Обновляет DOM с новыми товарами
     */
    async updateProductsDOM(products: any[], pagination?: any): Promise<void> {
        const mainProductsContainer = document.querySelector(
            ".catalog-page__products-container"
        );

        if (!mainProductsContainer) {
            console.warn("Не найден основной контейнер для обновления товаров");
            return;
        }

        // Если сервер вернул готовый HTML
        if (products.length > 0 && products[0].html) {
            mainProductsContainer.innerHTML = products[0].html;
        } else if (Array.isArray(products) && products.length > 0) {
            // Если это обычный массив товаров
            const productsHTML = await this.renderProductsHTML(products);
            mainProductsContainer.innerHTML = `<div class="catalog-products-grid">${productsHTML}</div>`;
        } else {
            // Пустые результаты
            mainProductsContainer.innerHTML =
                '<div class="empty-state">Товары не найдены</div>';
        }

        // Обновляем пагинацию если есть
        if (pagination) {
            this.updatePagination(pagination);
        }
    }

    /**
     * Генерирует HTML для товаров
     */
    private async renderProductsHTML(products: any[]): Promise<string> {
        return products
            .map(
                (product) => `
      <div class="product-card" data-product-id="${product.id}">
        <div class="product-card__image">
          <img src="${getProductImageUrl(product.image, '/assets/images/product-placeholder.jpg')}" alt="${product.name}" loading="lazy">
        </div>
        <div class="product-card__info">
          <h3 class="product-card__name">${product.name}</h3>
          <div class="product-card__price">${
              product.price ? product.price + " ₽" : "Цена по запросу"
          }</div>
          <div class="product-card__sku">Артикул: ${product.sku || "N/A"}</div>
        </div>
      </div>
    `
            )
            .join("");
    }

    /**
     * Обновляет пагинацию и сбрасывает автопагинацию
     */
    private updatePagination(pagination: any): void {
        this.resetAutoPagination(pagination);
    }

    /**
     * Сбрасывает автопагинацию и перезапускает ее с новыми данными
     */
    private resetAutoPagination(pagination: any): void {
        if (typeof window !== "undefined") {
            // Сбрасываем состояние пагинации
            (window as any).catalogPagination = {
                currentPage: pagination?.currentPage || 1,
                hasMorePages: pagination?.hasMorePages || false,
                isLoading: false,
                callUsComponentShown: !!document.getElementById(
                    "call-us-catalog-container"
                ),
            };

            // Переинициализируем наблюдение за скроллом
            this.reinitializeScrollObserver();
        }
    }

    /**
     * Переинициализирует наблюдение за скроллом для автопагинации
     */
    private reinitializeScrollObserver(): void {
        const event = new CustomEvent("catalog:pagination:reset", {
            detail: {
                fromFilters: true,
            },
        });
        document.dispatchEvent(event);
    }

    /**
     * Показывает/скрывает индикатор загрузки
     */
    showLoadingState(elementId: string, show: boolean): void {
        const element = document.getElementById(elementId);
        if (!element) return;

        // Найти ближайший родительский элемент для добавления класса loading-box
        const parentElement =
            element.closest(".loading-box-container") || element.parentElement;

        if (show) {
            element.classList.add("loading");

            // Добавляем класс loading-box к родительскому элементу
            if (parentElement) {
                parentElement.classList.add("loading-box");
            }

            // Добавляем overlay с индикатором загрузки
            // const overlay = document.createElement('div')
            // overlay.className = 'catalog-filters-loading-overlay'
            // overlay.innerHTML = `
            //   <div class="spinner">
            //     <svg width="20" height="20" viewBox="0 0 21 21" fill="none" xmlns="http://www.w3.org/2000/svg" class="loading-icon">
            //       <path d="M17.3 10.5C17.9627 10.5 18.5092 11.0402 18.4102 11.6955C18.3136 12.3348 18.1396 12.9614 17.891 13.5615C17.489 14.5321 16.8997 15.414 16.1569 16.1569C15.414 16.8997 14.5321 17.489 13.5615 17.891C12.9614 18.1396 12.3348 18.3136 11.6955 18.4102C11.0402 18.5092 10.5 17.9627 10.5 17.3C10.5 16.6373 11.0433 16.1129 11.6908 15.9719C12.0157 15.9012 12.3344 15.8016 12.643 15.6737C13.3224 15.3923 13.9398 14.9798 14.4598 14.4598C14.9798 13.9398 15.3923 13.3225 15.6737 12.643C15.8016 12.3344 15.9012 12.0157 15.9719 11.6908C16.1129 11.0433 16.6373 10.5 17.3 10.5Z" fill="#009afe"/>
            //     </svg>
            //     <span>Загрузка...</span>
            //   </div>
            // `
            // element.appendChild(overlay)
        } else {
            element.classList.remove("loading");

            // Убираем класс loading-box с родительского элемента
            if (parentElement) {
                parentElement.classList.remove("loading-box");
            }

            // // Удаляем overlay
            // const overlay = element.querySelector(
            //     ".catalog-filters-loading-overlay"
            // );
            // if (overlay) {
            //     overlay.remove();
            // }
        }
    }

    /**
     * Показывает сообщение об ошибке
     */
    showErrorMessage(elementId: string, message: string): void {
        console.error(`Ошибка в элементе ${elementId}:`, message);
        // TODO: Добавить красивое уведомление пользователю
    }
}
