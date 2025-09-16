import { createVueApp, mountApp, registerComponent } from "../../utils/vue";
import CatalogFiltersBar from "../components/catalog-filters/CatalogFiltersBar.vue";
import { useCatalogFilters } from "../../composables/useCatalogFilters";
import { getProductImageUrl } from "../../utils/images";

/**
 * Сервис инициализации фильтров каталога
 * Теперь с поддержкой AJAX обновления каталога
 */
export class CatalogFiltersInitializer {
    private mountedApps: Map<string, any> = new Map();
    private filtersComposables: Map<
        string,
        ReturnType<typeof useCatalogFilters>
    > = new Map();
    private debounceTimers: Map<string, NodeJS.Timeout> = new Map();
    private urlUpdateDebounceTimer: NodeJS.Timeout | null = null;

    /**
     * Инициализирует все экземпляры фильтров каталога на странице
     */
    async initialize(): Promise<void> {
        const filterElements = document.querySelectorAll(
            "[data-vue-catalog-filters]"
        );

        if (filterElements.length === 0) {
            return;
        }

        const initPromises = Array.from(filterElements).map(async (element) => {
            try {
                await this.initializeFilterElement(element as HTMLElement);
            } catch (error) {
                console.error("Ошибка инициализации фильтров каталога:", error);
            }
        });

        await Promise.all(initPromises);
    }

    /**
     * Инициализирует отдельный элемент фильтров
     */
    private async initializeFilterElement(element: HTMLElement): Promise<void> {
        const elementId =
            element.id || `catalog-filters-${Date.now()}-${Math.random()}`;

        // Устанавливаем ID если его нет
        if (!element.id) {
            element.id = elementId;
        }

        // Читаем данные из data-атрибутов
        const categorySlug = element.dataset.categorySlug || "";
        const filtersData = element.dataset.filtersData
            ? JSON.parse(element.dataset.filtersData)
            : [];

        // Найдем контейнер с фильтрами внутри элемента
        const filtersContainer = element.querySelector(".catalog-filters");
        if (filtersContainer) {
            // Проверяем, не инициализировано ли уже Vue на этом элементе
            if (filtersContainer.hasAttribute("data-vue-initialized")) {
                return;
            }

            // Помечаем как инициализированное
            filtersContainer.setAttribute("data-vue-initialized", "true");

            // Создаем composable для управления состоянием фильтров
            const filtersComposable = useCatalogFilters(categorySlug);
            this.filtersComposables.set(elementId, filtersComposable);

            // Устанавливаем начальные фильтры из серверных данных
            if (filtersData.length > 0) {
                filtersComposable.setInitialFilters(filtersData);
            }

            // Парсим и предустанавливаем фильтры из URL
            await this.parseAndApplyUrlFilters(
                elementId,
                filtersContainer,
                filtersComposable
            );

            // Добавляем обработчики событий к существующей Blade разметке
            this.attachEventListeners(
                filtersContainer,
                filtersData,
                categorySlug,
                elementId
            );
            this.mountedApps.set(elementId, {
                isLegacy: true,
                element: filtersContainer,
            });

            // Инициализируем обработчик истории браузера
            this.initializeHistoryHandling();
        } else {
            console.warn("Контейнер фильтров не найден в элементе:", element);
        }
    }

    /**
     * Подключает Vue обработчики к существующей Blade разметке
     */
    private attachEventListeners(
        container: Element,
        filtersData: any[],
        categorySlug: string,
        elementId: string
    ): void {
        const filtersComposable = this.filtersComposables.get(elementId);
        if (!filtersComposable) {
            console.error("Не найден composable для элемента:", elementId);
            return;
        }
        // Обработчики кликов для кнопок фильтров
        const filterButtons = container.querySelectorAll(
            ".catalog-filters__button--dropdown"
        );
        filterButtons.forEach((button) => {
            button.addEventListener("click", (event) => {
                const target = event.currentTarget as HTMLElement;
                const dropdown = target.closest(".catalog-filters__dropdown");

                if (dropdown) {
                    // Закрываем все остальные dropdown
                    const allDropdowns = container.querySelectorAll(
                        ".catalog-filters__dropdown"
                    );
                    allDropdowns.forEach((dd) => {
                        if (dd !== dropdown) {
                            dd.classList.remove("active");
                        }
                    });

                    // Переключаем текущий dropdown
                    dropdown.classList.toggle("active");
                }
            });
        });

        // Обработчик клика вне dropdown для закрытия
        document.addEventListener("click", (event) => {
            const target = event.target as HTMLElement;
            if (!target.closest(".catalog-filters__dropdown")) {
                const allDropdowns = container.querySelectorAll(
                    ".catalog-filters__dropdown"
                );
                allDropdowns.forEach((dropdown) => {
                    dropdown.classList.remove("active");
                });
            }
        });

        // Обработчики для чекбоксов - теперь с реальной AJAX фильтрацией
        const checkboxes = container.querySelectorAll('input[type="checkbox"]');

        checkboxes.forEach((checkbox) => {
            checkbox.addEventListener("change", async (event) => {
                const target = event.target as HTMLInputElement;

                // Проверяем на дубликаты перед обновлением
                const activeFilters = filtersComposable.activeFilters.value;

                if (target.checked) {
                    // Проверяем, нет ли уже такого значения
                    if (
                        !this.isFilterValueAlreadyActive(
                            activeFilters,
                            target.name,
                            target.value
                        )
                    ) {
                        filtersComposable.addFilterValue(
                            target.name,
                            target.value
                        );
                    }
                } else {
                    // Полностью удаляем все вхождения этого значения
                    this.removeFilterValueCompletely(
                        filtersComposable,
                        target.name,
                        target.value
                    );
                }

                // Обновляем названия атрибутов и текст кнопок
                this.updateFilterNamesAfterChange(container, target);

                // Применяем фильтры с задержкой (включает синхронизацию и обновление URL)
                await this.applyFiltersDebounced(elementId, categorySlug);
            });
        });

        // Обработчики для кнопок в подвале групп атрибутов
        const clearButtons = container.querySelectorAll(
            ".catalog-filters__clear-btn"
        );
        clearButtons.forEach((button) => {
            button.addEventListener("click", async (event) => {
                const target = event.target as HTMLElement;
                const dropdown = target.closest(
                    ".catalog-filters__dropdown-menu"
                );
                if (dropdown) {
                    const checkboxes = dropdown.querySelectorAll(
                        'input[type="checkbox"]'
                    ) as NodeListOf<HTMLInputElement>;

                    // Собираем все значения для полного удаления
                    const valuesToRemove: { name: string; value: string }[] =
                        [];
                    checkboxes.forEach((checkbox) => {
                        if (checkbox.checked) {
                            valuesToRemove.push({
                                name: checkbox.name,
                                value: checkbox.value,
                            });
                        }
                        checkbox.checked = false;
                    });

                    // Полностью удаляем все значения из состояния и URL
                    valuesToRemove.forEach(({ name, value }) => {
                        this.removeFilterValueCompletely(
                            filtersComposable,
                            name,
                            value
                        );
                    });

                    // Обновляем названия после очистки всех фильтров
                    this.updateFilterNamesAfterClear(container, dropdown);

                    // Применяем изменения (включает синхронизацию и обновление URL)
                    await this.applyFiltersNow(elementId, categorySlug);
                }
            });
        });

        const applyButtons = container.querySelectorAll(
            ".catalog-filters__apply-btn"
        );
        applyButtons.forEach((button) => {
            button.addEventListener("click", async (event) => {
                const target = event.target as HTMLElement;
                const dropdown = target.closest(".catalog-filters__dropdown");
                if (dropdown) {
                    dropdown.classList.remove("active");

                    // Применяем фильтры немедленно
                    await this.applyFiltersNow(elementId, categorySlug);
                }
            });
        });

        // Обработчики переключения атрибутов в двухколоночной структуре
        const attributeItems = container.querySelectorAll(
            ".catalog-filters__attribute-item"
        );
        attributeItems.forEach((item) => {
            item.addEventListener("click", (event) => {
                const target = event.target as HTMLElement;
                const attributeButton = target.closest(
                    ".catalog-filters__attribute-item"
                ) as HTMLElement;
                const filterId = attributeButton.dataset.attributeFilterId;

                if (filterId) {
                    // Убираем активный класс у всех атрибутов в этой группе
                    const parentDropdown = attributeButton.closest(
                        ".catalog-filters__dropdown"
                    );
                    if (parentDropdown) {
                        const allAttributes = parentDropdown.querySelectorAll(
                            ".catalog-filters__attribute-item"
                        );
                        allAttributes.forEach((attr) =>
                            attr.classList.remove("active")
                        );

                        // Добавляем активный класс текущему атрибуту
                        attributeButton.classList.add("active");

                        // Показываем соответствующую панель значений
                        const allValuesPanels = parentDropdown.querySelectorAll(
                            ".catalog-filters__values-panel"
                        );
                        allValuesPanels.forEach((panel) =>
                            panel.classList.remove("active")
                        );

                        // Ищем именно панель значений, а не элемент атрибута
                        const targetPanel = parentDropdown.querySelector(
                            `.catalog-filters__values-panel[data-attribute-filter-id="${filterId}"]`
                        );
                        if (targetPanel) {
                            targetPanel.classList.add("active");
                        } else {
                            console.warn(
                                "Панель значений не найдена для фильтра:",
                                filterId
                            );
                        }
                    }
                }
            });
        });
    }

    /**
     * Применяет фильтры с задержкой (debounce)
     */
    private async applyFiltersDebounced(
        elementId: string,
        categorySlug: string
    ): Promise<void> {
        // Очищаем предыдущий таймер если есть
        const existingTimer = this.debounceTimers.get(elementId);
        if (existingTimer) {
            clearTimeout(existingTimer);
        }

        // Устанавливаем новый таймер
        const timer = setTimeout(async () => {
            await this.applyFiltersNow(elementId, categorySlug);
            this.debounceTimers.delete(elementId);
        }, 500); // 500ms задержка

        this.debounceTimers.set(elementId, timer);
    }

    /**
     * Применяет фильтры немедленно
     */
    private async applyFiltersNow(
        elementId: string,
        categorySlug: string
    ): Promise<void> {
        const filtersComposable = this.filtersComposables.get(elementId);
        if (!filtersComposable) {
            return;
        }

        try {
            // Показываем индикатор загрузки
            this.showLoadingState(elementId, true);

            // Сначала синхронизируем состояние DOM без обновления URL
            this.synchronizeFiltersState(elementId);

            // Применяем фильтры через composable
            const result = await filtersComposable.applyFilters(categorySlug);

            // Обновляем DOM с новыми товарами
            await this.updateProductsDOM(
                elementId,
                result.products,
                result.pagination
            );

            // Обновляем URL с новыми параметрами фильтров (последним этапом)
            this.updateUrlWithFilters(
                categorySlug,
                filtersComposable.activeFilters.value
            );
        } catch (error) {
            console.error("❌ Ошибка при применении фильтров:", error);
            this.showErrorMessage(elementId, "Не удалось применить фильтры");
        } finally {
            // Скрываем индикатор загрузки
            this.showLoadingState(elementId, false);
        }
    }

    /**
     * Обновляет DOM с новыми товарами
     * Backend теперь возвращает полную HTML структуру с компонентами
     */
    private async updateProductsDOM(
        elementId: string,
        products: any[],
        pagination?: any
    ): Promise<void> {
        // Находим основной контейнер с товарами
        const mainProductsContainer = document.querySelector(
            ".catalog-page__products-container"
        );

        if (!mainProductsContainer) {
            console.warn("Не найден основной контейнер для обновления товаров");
            return;
        }

        // Если сервер вернул готовый HTML (из CatalogWebController)
        if (products.length > 0 && products[0].html) {
            mainProductsContainer.innerHTML = products[0].html;
        } else if (Array.isArray(products) && products.length > 0) {
            // Если это обычный массив товаров, генерируем простую структуру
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
        // Простая генерация HTML для товаров
        // В реальном проекте может использоваться более сложная логика или шаблоны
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
     * Показывает/скрывает индикатор загрузки
     */
    private showLoadingState(elementId: string, show: boolean): void {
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
        } else {
            element.classList.remove("loading");

            // Убираем класс loading-box с родительского элемента
            if (parentElement) {
                parentElement.classList.remove("loading-box");
            }
        }
    }

    /**
     * Показывает сообщение об ошибке
     */
    private showErrorMessage(elementId: string, message: string): void {
        // Простое уведомление об ошибке
        console.error(`Ошибка в элементе ${elementId}:`, message);
        // TODO: Добавить красивое уведомление пользователю
    }

    /**
     * Обновляет пагинацию и сбрасывает автопагинацию
     */
    private updatePagination(pagination: any): void {
        // Сбрасываем автопагинацию при изменении фильтров
        this.resetAutoPagination(pagination);
    }

    /**
     * Сбрасывает автопагинацию и перезапускает ее с новыми данными
     */
    private resetAutoPagination(pagination: any): void {
        // Обновляем глобальные переменные пагинации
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
        // Отправляем кастомное событие для переинициализации пагинации
        const event = new CustomEvent("catalog:pagination:reset", {
            detail: {
                fromFilters: true,
            },
        });
        document.dispatchEvent(event);
    }

    /**
     * Проверяет, есть ли уже такое значение в активных фильтрах
     */
    private isFilterValueAlreadyActive(
        activeFilters: any,
        filterName: string,
        value: string
    ): boolean {
        const normalizedFilterName = filterName.replace(/\[\]$/, "");

        if (
            normalizedFilterName === "manufacturers" &&
            activeFilters.manufacturers
        ) {
            return activeFilters.manufacturers.includes(Number(value));
        }

        if (normalizedFilterName === "categories" && activeFilters.categories) {
            return activeFilters.categories.includes(Number(value));
        }

        if (filterName.startsWith("attributes[") && activeFilters.attributes) {
            const attributeMatch = filterName.match(/attributes\[(\d+)\]/);
            if (attributeMatch) {
                const attributeId = attributeMatch[1];
                const attributeValues = activeFilters.attributes[attributeId];
                return (
                    Array.isArray(attributeValues) &&
                    attributeValues.includes(value)
                );
            }
        }

        return false;
    }

    /**
      const attributeMatch = filterName.match(/attributes\[(\d+)\]/)
      if (attributeMatch) {
        const attributeId = attributeMatch[1]
        const attributeValues = activeFilters.attributes[attributeId]
        return Array.isArray(attributeValues) && attributeValues.includes(value)
      }
    }
    
    return false
  }



  /**
   * Полностью удаляет значение фильтра, включая все дубликаты
   */
    private removeFilterValueCompletely(
        composable: ReturnType<typeof useCatalogFilters>,
        filterName: string,
        value: string
    ): void {
        const normalizedFilterName = filterName.replace(/\[\]$/, "");

        // Продолжаем удалять пока есть значение
        let attempts = 0;
        const maxAttempts = 10; // Предотвращаем бесконечные циклы

        while (
            attempts < maxAttempts &&
            this.isFilterValueAlreadyActive(
                composable.activeFilters.value,
                filterName,
                value
            )
        ) {
            composable.removeFilterValue(filterName, value);
            attempts++;
        }

        // Дополнительная очистка - принудительно удаляем значение из массива
        if (
            normalizedFilterName === "manufacturers" &&
            composable.activeFilters.value.manufacturers
        ) {
            const index =
                composable.activeFilters.value.manufacturers.findIndex(
                    (id) => Number(id) === Number(value)
                );
            if (index !== -1) {
                composable.activeFilters.value.manufacturers.splice(index, 1);
                // Если массив пустой, удаляем свойство
                if (composable.activeFilters.value.manufacturers.length === 0) {
                    delete composable.activeFilters.value.manufacturers;
                }
            }
        } else if (
            normalizedFilterName === "categories" &&
            composable.activeFilters.value.categories
        ) {
            const index = composable.activeFilters.value.categories.findIndex(
                (id) => Number(id) === Number(value)
            );
            if (index !== -1) {
                composable.activeFilters.value.categories.splice(index, 1);
                if (composable.activeFilters.value.categories.length === 0) {
                    delete composable.activeFilters.value.categories;
                }
            }
        } else if (
            filterName.startsWith("attributes[") &&
            composable.activeFilters.value.attributes
        ) {
            const attributeMatch = filterName.match(/attributes\[(\d+)\]/);
            if (attributeMatch) {
                const attributeId = attributeMatch[1];
                if (composable.activeFilters.value.attributes[attributeId]) {
                    const index = composable.activeFilters.value.attributes[
                        attributeId
                    ].findIndex((val) => String(val) === String(value));
                    if (index !== -1) {
                        composable.activeFilters.value.attributes[
                            attributeId
                        ].splice(index, 1);
                        if (
                            composable.activeFilters.value.attributes[
                                attributeId
                            ].length === 0
                        ) {
                            delete composable.activeFilters.value.attributes[
                                attributeId
                            ];
                        }
                        if (
                            Object.keys(
                                composable.activeFilters.value.attributes
                            ).length === 0
                        ) {
                            delete composable.activeFilters.value.attributes;
                        }
                    }
                }
            }
        }
    }

    /**
     * Полностью очищает фильтр определённого типа
     */
    private clearFilterTypeCompletely(
        composable: ReturnType<typeof useCatalogFilters>,
        filterType: "manufacturers" | "categories" | "attributes"
    ): void {
        switch (filterType) {
            case "manufacturers":
                if (composable.activeFilters.value.manufacturers) {
                    composable.activeFilters.value.manufacturers = [];
                    delete composable.activeFilters.value.manufacturers;
                }
                break;
            case "categories":
                if (composable.activeFilters.value.categories) {
                    composable.activeFilters.value.categories = [];
                    delete composable.activeFilters.value.categories;
                }
                break;
            case "attributes":
                if (composable.activeFilters.value.attributes) {
                    composable.activeFilters.value.attributes = {};
                    delete composable.activeFilters.value.attributes;
                }
                break;
        }
    }

    /**
     * Переинициализирует все фильтры
     */
    async reinitialize(): Promise<void> {
        await this.cleanup();
        await this.initialize();
    }

    /**
     * Очищает все смонтированные приложения
     */
    async cleanup(): Promise<void> {
        // Очищаем все таймеры debounce
        for (const [elementId, timer] of this.debounceTimers) {
            clearTimeout(timer);
        }
        this.debounceTimers.clear();

        // Очищаем URL таймер
        if (this.urlUpdateDebounceTimer) {
            clearTimeout(this.urlUpdateDebounceTimer);
            this.urlUpdateDebounceTimer = null;
        }

        // Очищаем приложения
        for (const [elementId, app] of this.mountedApps) {
            try {
                if (app && typeof app === "object") {
                    if (typeof app.unmount === "function") {
                        // Полноценное Vue приложение
                        app.unmount();
                    } else if (app.isLegacy && app.element) {
                        // Legacy подход с обработчиками событий
                        const element = app.element as Element;
                        element.removeAttribute("data-vue-initialized");
                    }
                }
            } catch (error) {
                console.error(
                    `Ошибка при размонтировании приложения ${elementId}:`,
                    error
                );
            }
        }

        // Очищаем все коллекции
        this.mountedApps.clear();
        this.filtersComposables.clear();
    }

    /**
     * Обновляет фильтры для конкретного элемента
     */
    async updateFilters(elementId: string, newFilters: any[]): Promise<void> {
        const app = this.mountedApps.get(elementId);

        if (app && app._instance) {
            try {
                // Переинициализируем компонент при необходимости
            } catch (error) {
                console.error(
                    `Ошибка обновления фильтров для элемента ${elementId}:`,
                    error
                );
            }
        }
    }

    /**
     * Получает экземпляр приложения по ID элемента
     */
    getAppInstance(elementId: string): any {
        return this.mountedApps.get(elementId);
    }

    /**
     * Проверяет, инициализированы ли фильтры для элемента
     */
    isInitialized(elementId: string): boolean {
        return this.mountedApps.has(elementId);
    }

    /**
     * Получает количество смонтированных приложений
     */
    getMountedAppsCount(): number {
        return this.mountedApps.size;
    }

    /**
     * Обновляет URL с текущими параметрами фильтров с debounce
     */
    private updateUrlWithFilters(
        categorySlug: string,
        activeFilters: any
    ): void {
        // Очищаем предыдущий таймер
        if (this.urlUpdateDebounceTimer) {
            clearTimeout(this.urlUpdateDebounceTimer);
        }

        // Устанавливаем задержку для обновления URL
        this.urlUpdateDebounceTimer = setTimeout(() => {
            this.performUrlUpdate(categorySlug, activeFilters);
        }, 200); // 200ms задержка для большей стабильности при быстрых кликах
    }

    /**
     * Выполняет обновление URL
     */
    private performUrlUpdate(categorySlug: string, activeFilters: any): void {
        const url = new URL(window.location.href);

        // ВАЖНО: Создаем совершенно новый URLSearchParams без существующих параметров
        const searchParams = new URLSearchParams();

        // Сначала синхронизируем и очищаем состояние фильтров
        const cleanedFilters =
            this.cleanAndValidateActiveFilters(activeFilters);

        // Сохраняем текущую страницу если есть
        if (url.searchParams.get("page")) {
            searchParams.set("page", "1"); // Сбрасываем на первую страницу при изменении фильтров
        }

        // Производители
        if (
            cleanedFilters.manufacturers &&
            cleanedFilters.manufacturers.length > 0
        ) {
            // Дедупликация и валидация
            const uniqueManufacturers = [
                ...new Set(
                    cleanedFilters.manufacturers
                        .map((id) => String(id))
                        .filter((id) => id && id !== "undefined")
                ),
            ];
            uniqueManufacturers.forEach((manufacturerId: string) => {
                searchParams.append("manufacturers[]", manufacturerId);
            });
        }

        // Атрибуты в прозрачном формате
        if (
            cleanedFilters.attributes &&
            Object.keys(cleanedFilters.attributes).length > 0
        ) {
            Object.entries(cleanedFilters.attributes).forEach(
                ([attributeId, values]) => {
                    if (Array.isArray(values) && values.length > 0) {
                        // Дедупликация и валидация значений атрибутов
                        const uniqueValues = [
                            ...new Set(
                                values
                                    .map((v) => String(v))
                                    .filter((v) => v && v !== "undefined")
                            ),
                        ];
                        uniqueValues.forEach((value: string) => {
                            searchParams.append(
                                `attributes[${attributeId}][]`,
                                value
                            );
                        });
                    }
                }
            );
        }

        // Категории
        if (cleanedFilters.categories && cleanedFilters.categories.length > 0) {
            // Дедупликация и валидация
            const uniqueCategories = [
                ...new Set(
                    cleanedFilters.categories
                        .map((id) => String(id))
                        .filter((id) => id && id !== "undefined")
                ),
            ];
            uniqueCategories.forEach((categoryId: string) => {
                searchParams.append("categories[]", categoryId);
            });
        }

        // Цена
        if (cleanedFilters.price) {
            if (
                cleanedFilters.price.min !== undefined &&
                cleanedFilters.price.min !== null
            ) {
                searchParams.set(
                    "price_from",
                    String(cleanedFilters.price.min)
                );
            }
            if (
                cleanedFilters.price.max !== undefined &&
                cleanedFilters.price.max !== null
            ) {
                searchParams.set("price_to", String(cleanedFilters.price.max));
            }
        }

        // Сортировка
        if (cleanedFilters.sort) {
            searchParams.set("sort", cleanedFilters.sort);
        }

        // Обновляем URL без перезагрузки страницы
        const newUrl = `${url.origin}${url.pathname}${
            searchParams.toString() ? "?" + searchParams.toString() : ""
        }`;

        // Отладка: показываем разницу в URL
        const currentFullUrl = window.location.href;

        // Проверяем что URL действительно изменился перед обновлением
        if (newUrl === currentFullUrl) {
            return;
        }

        try {
            // Сериализуем cleanedFilters в обычный объект (убираем Vue Proxy)
            const serializedFilters = JSON.parse(
                JSON.stringify(cleanedFilters)
            );

            window.history.pushState(
                {
                    filters: serializedFilters,
                    categorySlug,
                    timestamp: Date.now(), // Добавляем timestamp для отладки
                },
                "",
                newUrl
            );
        } catch (error) {
            console.warn("❌ Не удалось обновить URL:", error);
        }
    }

    /**
     * Очищает и валидирует активные фильтры
     */
    private cleanAndValidateActiveFilters(activeFilters: any): any {
        const cleaned: any = {};

        // Производители: удаляем дубликаты и невалидные значения
        if (
            activeFilters.manufacturers &&
            Array.isArray(activeFilters.manufacturers) &&
            activeFilters.manufacturers.length > 0
        ) {
            const validManufacturers = [
                ...new Set(
                    activeFilters.manufacturers
                        .filter(
                            (id) =>
                                id !== null &&
                                id !== undefined &&
                                id !== "" &&
                                !isNaN(Number(id))
                        )
                        .map((id) => Number(id))
                ),
            ];
            if (validManufacturers.length > 0) {
                cleaned.manufacturers = validManufacturers;
            }
        }

        // Атрибуты: удаляем дубликаты и пустые группы
        if (
            activeFilters.attributes &&
            typeof activeFilters.attributes === "object"
        ) {
            const cleanedAttributes: any = {};
            Object.entries(activeFilters.attributes).forEach(
                ([attributeId, values]) => {
                    if (Array.isArray(values) && values.length > 0) {
                        const validValues = [
                            ...new Set(
                                values
                                    .filter(
                                        (val) =>
                                            val !== null &&
                                            val !== undefined &&
                                            val !== ""
                                    )
                                    .map((val) => String(val))
                            ),
                        ];
                        if (validValues.length > 0) {
                            cleanedAttributes[attributeId] = validValues;
                        }
                    }
                }
            );
            if (Object.keys(cleanedAttributes).length > 0) {
                cleaned.attributes = cleanedAttributes;
            }
        }

        // Категории: удаляем дубликаты и невалидные значения
        if (
            activeFilters.categories &&
            Array.isArray(activeFilters.categories) &&
            activeFilters.categories.length > 0
        ) {
            const validCategories = [
                ...new Set(
                    activeFilters.categories
                        .filter(
                            (id) =>
                                id !== null &&
                                id !== undefined &&
                                id !== "" &&
                                !isNaN(Number(id))
                        )
                        .map((id) => Number(id))
                ),
            ];
            if (validCategories.length > 0) {
                cleaned.categories = validCategories;
            }
        }

        // Цена: проверяем наличие валидных значений
        if (activeFilters.price && typeof activeFilters.price === "object") {
            const priceFilter: any = {};
            if (
                activeFilters.price.min !== undefined &&
                activeFilters.price.min !== null &&
                !isNaN(Number(activeFilters.price.min))
            ) {
                priceFilter.min = Number(activeFilters.price.min);
            }
            if (
                activeFilters.price.max !== undefined &&
                activeFilters.price.max !== null &&
                !isNaN(Number(activeFilters.price.max))
            ) {
                priceFilter.max = Number(activeFilters.price.max);
            }
            if (Object.keys(priceFilter).length > 0) {
                cleaned.price = priceFilter;
            }
        }

        // Сортировка: проверяем что это не пустая строка
        if (
            activeFilters.sort &&
            typeof activeFilters.sort === "string" &&
            activeFilters.sort.trim() !== ""
        ) {
            cleaned.sort = activeFilters.sort.trim();
        }

        return cleaned;
    }

    /**
     * Синхронизирует состояние между URL, активными фильтрами и DOM (без обновления URL)
     */
    private synchronizeFiltersState(elementId: string): void {
        const filtersComposable = this.filtersComposables.get(elementId);
        if (!filtersComposable) return;

        const element = document.getElementById(elementId);
        if (!element) return;

        const container = element.querySelector(".catalog-filters");
        if (!container) return;

        // Парсим текущие URL параметры
        const urlFilters = this.parseUrlFilters();

        // Получаем активные фильтры из composable
        const activeFilters = filtersComposable.activeFilters.value;

        // Очищаем оба состояния
        const cleanedUrlFilters =
            this.cleanAndValidateActiveFilters(urlFilters);
        const cleanedActiveFilters =
            this.cleanAndValidateActiveFilters(activeFilters);

        // Проверяем соответствие между URL и активными фильтрами
        const inconsistencies = this.findFilterInconsistencies(
            cleanedUrlFilters,
            cleanedActiveFilters
        );

        if (inconsistencies.length > 0) {
            console.warn(
                "⚠️ Обнаружены несоответствия в фильтрах:",
                inconsistencies
            );

            // Синхронизируем только DOM с активными фильтрами (URL обновится позже)
            this.syncDomWithActiveFilters(container, cleanedActiveFilters);
        }
    }

    /**
     * Находит несоответствия между двумя наборами фильтров
     */
    private findFilterInconsistencies(filters1: any, filters2: any): string[] {
        const issues: string[] = [];

        // Проверяем производителей
        if (
            !this.arraysEqual(
                filters1.manufacturers || [],
                filters2.manufacturers || []
            )
        ) {
            issues.push("Несоответствие в производителях");
        }

        // Проверяем категории
        if (
            !this.arraysEqual(
                filters1.categories || [],
                filters2.categories || []
            )
        ) {
            issues.push("Несоответствие в категориях");
        }

        // Проверяем атрибуты
        const attrs1 = filters1.attributes || {};
        const attrs2 = filters2.attributes || {};
        const allAttrIds = [
            ...new Set([...Object.keys(attrs1), ...Object.keys(attrs2)]),
        ];

        for (const attrId of allAttrIds) {
            if (!this.arraysEqual(attrs1[attrId] || [], attrs2[attrId] || [])) {
                issues.push(`Несоответствие в атрибуте ${attrId}`);
            }
        }

        return issues;
    }

    /**
     * Сравнивает два массива (порядок не важен)
     */
    private arraysEqual(arr1: any[], arr2: any[]): boolean {
        if (arr1.length !== arr2.length) return false;
        const sorted1 = [...arr1].sort();
        const sorted2 = [...arr2].sort();
        return sorted1.every((val, index) => val === sorted2[index]);
    }

    /**
     * Синхронизирует DOM с активными фильтрами
     */
    private syncDomWithActiveFilters(
        container: Element,
        activeFilters: any
    ): void {
        // Сначала сбрасываем все чекбоксы
        const allCheckboxes = container.querySelectorAll(
            'input[type="checkbox"]'
        ) as NodeListOf<HTMLInputElement>;
        allCheckboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });

        // Устанавливаем чекбоксы согласно активным фильтрам

        // Производители
        if (
            activeFilters.manufacturers &&
            activeFilters.manufacturers.length > 0
        ) {
            activeFilters.manufacturers.forEach((manufacturerId: number) => {
                const checkbox = container.querySelector(
                    `input[name="manufacturers[]"][value="${manufacturerId}"]`
                ) as HTMLInputElement;
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        }

        // Атрибуты
        if (
            activeFilters.attributes &&
            Object.keys(activeFilters.attributes).length > 0
        ) {
            Object.entries(activeFilters.attributes).forEach(
                ([attributeId, values]) => {
                    if (Array.isArray(values)) {
                        values.forEach((value: string) => {
                            const checkbox = container.querySelector(
                                `input[name="attributes[${attributeId}][]"][value="${value}"]`
                            ) as HTMLInputElement;
                            if (checkbox) {
                                checkbox.checked = true;
                            }
                        });
                    }
                }
            );
        }

        // Обновляем UI элементы (кнопки, счетчики)
        this.updateFilterButtonsState(container, activeFilters);
    }

    /**
     * Обработчик события "nazad" в браузере
     */
    private handlePopState = (event: PopStateEvent) => {
        // Если есть состояние с фильтрами, восстанавливаем их
        if (event.state && event.state.filters) {
            // Найдем соответствующий инициализатор и обновим фильтры
            for (const [elementId, composable] of this.filtersComposables) {
                try {
                    // Восстанавливаем состояние фильтров
                    Object.assign(
                        composable.activeFilters.value,
                        event.state.filters
                    );

                    // Применяем фильтры
                    this.applyFiltersNow(
                        elementId,
                        event.state.categorySlug || ""
                    );
                    break;
                } catch (error) {
                    console.error(
                        "Ошибка при восстановлении фильтров из истории:",
                        error
                    );
                }
            }
        } else {
            // Если нет состояния, перезагружаем страницу
            window.location.reload();
        }
    };

    /**
     * Парсит URL параметры и предустанавливает фильтры
     */
    private async parseAndApplyUrlFilters(
        elementId: string,
        container: Element,
        composable: ReturnType<typeof useCatalogFilters>
    ): Promise<void> {
        try {
            const urlFilters = this.parseUrlFilters();

            if (
                Object.keys(urlFilters).length === 0 ||
                this.isFiltersEmpty(urlFilters)
            ) {
                await this.resetAllFilters(container, composable);
                return;
            }

            // Обновляем состояние composable
            this.applyUrlFiltersToComposable(composable, urlFilters);

            // Предустанавливаем состояния чекбоксов в DOM
            await this.presetFilterCheckboxes(container, urlFilters);
        } catch (error) {
            console.error("❌ Ошибка при парсинге фильтров из URL:", error, {
                stack: error.stack,
                elementId,
                currentUrl: window.location.href,
            });
        }
    }

    /**
     * Парсит URL параметры и возвращает объект с фильтрами
     */
    private parseUrlFilters(): any {
        const urlParams = new URLSearchParams(window.location.search);
        const filters: any = {
            manufacturers: [],
            attributes: {},
            categories: [],
            price: {},
            sort: null,
        };

        // Производители: manufacturers[]=1&manufacturers[]=2
        const manufacturerParams = urlParams.getAll("manufacturers[]");
        if (manufacturerParams.length > 0) {
            // Удаляем дубликаты с помощью Set
            const uniqueIds = [
                ...new Set(
                    manufacturerParams
                        .map((id) => parseInt(id, 10))
                        .filter((id) => !isNaN(id))
                ),
            ];
            filters.manufacturers = uniqueIds;
        }

        // Атрибуты: attributes[63812][]=127&attributes[63813][]=220
        const attributeValuesMap = new Map<number, string[]>();
        urlParams.forEach((value, key) => {
            const attributeMatch = key.match(/^attributes\[(\d+)\]\[\]$/);
            if (attributeMatch) {
                const attributeId = parseInt(attributeMatch[1], 10);
                if (!isNaN(attributeId)) {
                    if (!attributeValuesMap.has(attributeId)) {
                        attributeValuesMap.set(attributeId, []);
                    }
                    attributeValuesMap.get(attributeId)!.push(value);
                }
            }
        });

        // Удаляем дубликаты для каждого атрибута
        attributeValuesMap.forEach((values, attributeId) => {
            filters.attributes[attributeId] = [...new Set(values)];
        });

        // Категории: categories[]=123&categories[]=124
        const categoryParams = urlParams.getAll("categories[]");
        if (categoryParams.length > 0) {
            // Удаляем дубликаты с помощью Set
            const uniqueIds = [
                ...new Set(
                    categoryParams
                        .map((id) => parseInt(id, 10))
                        .filter((id) => !isNaN(id))
                ),
            ];
            filters.categories = uniqueIds;
        }

        // Цена: price_from=1000&price_to=5000
        const priceFrom = urlParams.get("price_from");
        const priceTo = urlParams.get("price_to");
        if (priceFrom || priceTo) {
            filters.price = {};
            if (priceFrom) filters.price.min = parseInt(priceFrom, 10);
            if (priceTo) filters.price.max = parseInt(priceTo, 10);
        }

        // Сортировка: sort=price_desc
        const sortParam = urlParams.get("sort");
        if (sortParam) {
            filters.sort = sortParam;
        }

        return filters;
    }

    /**
     * Проверяет, пусты ли фильтры
     */
    private isFiltersEmpty(filters: any): boolean {
        return (
            (!filters.manufacturers || filters.manufacturers.length === 0) &&
            (!filters.attributes ||
                Object.keys(filters.attributes).length === 0) &&
            (!filters.categories || filters.categories.length === 0) &&
            (!filters.price ||
                (filters.price.min === undefined &&
                    filters.price.max === undefined)) &&
            !filters.sort
        );
    }

    /**
     * Применяет фильтры из URL к composable
     */
    private applyUrlFiltersToComposable(
        composable: ReturnType<typeof useCatalogFilters>,
        urlFilters: any
    ): void {
        // Сначала очищаем все фильтры
        composable.clearAllFilters();

        // Производители
        if (urlFilters.manufacturers?.length > 0) {
            urlFilters.manufacturers.forEach((manufacturerId: number) => {
                composable.addFilterValue("manufacturers", manufacturerId);
            });
        }

        // Атрибуты
        if (
            urlFilters.attributes &&
            Object.keys(urlFilters.attributes).length > 0
        ) {
            Object.entries(urlFilters.attributes).forEach(
                ([attributeId, values]) => {
                    if (Array.isArray(values)) {
                        values.forEach((value: string) => {
                            composable.addFilterValue(
                                `attributes[${attributeId}]`,
                                value
                            );
                        });
                    }
                }
            );
        }

        // Категории
        if (urlFilters.categories?.length > 0) {
            urlFilters.categories.forEach((categoryId: number) => {
                composable.addFilterValue("categories", categoryId);
            });
        }

        // Цена
        if (
            urlFilters.price &&
            (urlFilters.price.min !== undefined ||
                urlFilters.price.max !== undefined)
        ) {
            if (urlFilters.price.min !== undefined) {
                composable.addFilterValue("price_from", urlFilters.price.min);
            }
            if (urlFilters.price.max !== undefined) {
                composable.addFilterValue("price_to", urlFilters.price.max);
            }
        }
    }

    /**
     * Предустанавливает состояния чекбоксов согласно фильтрам из URL
     */
    private async presetFilterCheckboxes(
        container: Element,
        urlFilters: any
    ): Promise<void> {
        // Производители
        if (urlFilters.manufacturers?.length > 0) {
            urlFilters.manufacturers.forEach((manufacturerId: number) => {
                const checkbox = container.querySelector(
                    `input[name="manufacturers[]"][value="${manufacturerId}"]`
                ) as HTMLInputElement;
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        }

        // Атрибуты
        if (
            urlFilters.attributes &&
            Object.keys(urlFilters.attributes).length > 0
        ) {
            Object.entries(urlFilters.attributes).forEach(
                ([attributeId, values]) => {
                    if (Array.isArray(values)) {
                        values.forEach((value: string) => {
                            const checkbox = container.querySelector(
                                `input[name="attributes[${attributeId}][]"][value="${value}"]`
                            ) as HTMLInputElement;
                            if (checkbox) {
                                checkbox.checked = true;
                            }
                        });
                    }
                }
            );
        }

        // Обновляем кнопки фильтров с подсчетом активных значений
        await this.updateFilterButtonsState(container, urlFilters);
    }

    /**
     * Обновляет состояние кнопок фильтров (активные/количество)
     * Использует те же методы, что вызываются при кликах пользователя
     */
    private async updateFilterButtonsState(
        container: Element,
        urlFilters: any
    ): Promise<void> {
        // Находим все установленные чекбоксы и обновляем счетчики
        // используя ТОТ ЖЕ механизм, что работает при кликах
        const checkedBoxes = container.querySelectorAll(
            'input[type="checkbox"]:checked'
        ) as NodeListOf<HTMLInputElement>;

        checkedBoxes.forEach((checkbox) => {
            // Используем точно тот же метод, что вызывается при клике пользователя
            this.updateFilterNamesAfterChange(container, checkbox);
        });

        // Обновляем счетчики в подвалах панелей
        this.updateAllPanelFooterCounts(container);
    }

    /**
     * Обновляет названия атрибутов для всех групп
     */
    private updateAttributeNamesForAllGroups(container: Element): void {
        const attributeDropdowns = container.querySelectorAll(
            '.catalog-filters__dropdown[data-filter-type="attribute_group"]'
        );

        attributeDropdowns.forEach((dropdown) => {
            const attributeItems = dropdown.querySelectorAll(
                ".catalog-filters__attribute-item"
            );

            attributeItems.forEach((item) => {
                const attributeId = (item as HTMLElement).dataset
                    .attributeFilterId;
                if (!attributeId) return;

                const attributeName = item.querySelector(
                    ".catalog-filters__attribute-name"
                );
                if (!attributeName) return;

                // Подсчитываем выбранные значения для этого атрибута
                const selectedValues = dropdown.querySelectorAll(
                    `input[name="attributes[${attributeId}][]"]:checked`
                );
                const count = selectedValues.length;

                // Получаем базовое название атрибута (убираем старый счетчик)
                const baseNameText =
                    attributeName.textContent?.replace(/\s*\(\d+\)$/, "") || "";

                // Убираем существующий span-счетчик если есть
                let countElement = attributeName.querySelector(
                    ".catalog-filters__count"
                );
                if (countElement) {
                    countElement.remove();
                }

                // Устанавливаем базовое название
                attributeName.textContent = baseNameText;

                if (count > 0) {
                    // Создаем span с счетчиком
                    countElement = document.createElement("span");
                    countElement.className = "catalog-filters__count";
                    countElement.textContent = `(${count})`;
                    attributeName.appendChild(countElement);

                    item.classList.add("selected");
                } else {
                    item.classList.remove("selected");
                }
            });
        });
    }

    /**
     * Сбрасывает все фильтры
     */
    private async resetAllFilters(
        container: Element,
        composable: ReturnType<typeof useCatalogFilters>
    ): Promise<void> {
        // Очищаем состояние composable
        composable.clearAllFilters();

        // Снимаем все чекбоксы
        const allCheckboxes = container.querySelectorAll(
            'input[type="checkbox"]'
        ) as NodeListOf<HTMLInputElement>;
        allCheckboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });

        // Убираем активные классы с кнопок
        const activeButtons = container.querySelectorAll(
            ".catalog-filters__button.active"
        );
        activeButtons.forEach((button) => {
            button.classList.remove("active");
        });

        // Убираем счетчики
        const countElements = container.querySelectorAll(
            ".catalog-filters__count"
        );
        countElements.forEach((element) => {
            element.remove();
        });

        // Сбрасываем названия атрибутов в левой колонке
        this.resetAllAttributeNames(container);

        // Обновляем счетчики в подвалах панелей (все в 0)
        this.updateAllPanelFooterCounts(container);
    }

    /**
     * Сбрасывает названия всех атрибутов во всех группах
     */
    private resetAllAttributeNames(container: Element): void {
        const attributeItems = container.querySelectorAll(
            ".catalog-filters__attribute-item"
        );

        attributeItems.forEach((item) => {
            // Счетчики уже удалены глобально в resetAllFilters, просто убираем класс selected
            item.classList.remove("selected");
        });
    }

    /**
     * Инициализирует обработчик истории браузера
     */
    private initializeHistoryHandling(): void {
        // Добавляем обработчик только один раз
        const windowWithFlag = window as any;
        if (!windowWithFlag.catalogFiltersHistoryInitialized) {
            window.addEventListener("popstate", this.handlePopState);
            windowWithFlag.catalogFiltersHistoryInitialized = true;
        }
    }

    /**
     * Обновляет названия атрибутов и текст кнопок после изменения чекбокса
     */
    private updateFilterNamesAfterChange(
        container: Element,
        checkbox: HTMLInputElement
    ): void {
        try {
            // Определяем тип фильтра по name атрибуту
            if (checkbox.name === "manufacturers[]") {
                this.updateManufacturerButtonText(container);
            } else if (checkbox.name.startsWith("attributes[")) {
                this.updateAttributeGroupButtonText(container, checkbox);
                this.updateActiveAttributeName(container, checkbox);
            }
        } catch (error) {
            console.error("Ошибка при обновлении названий фильтров:", error);
        }
    }

    /**
     * Обновляет названия после очистки всех фильтров в группе
     */
    private updateFilterNamesAfterClear(
        container: Element,
        dropdown: Element
    ): void {
        try {
            // Проверяем, это производитель или группа атрибутов
            const manufacturerDropdown = dropdown.closest(
                ".catalog-filters__dropdown--manufacturer"
            );
            const attributeGroupDropdown = dropdown.closest(
                ".catalog-filters__dropdown-menu--attribute-groups"
            );

            if (manufacturerDropdown) {
                this.updateManufacturerButtonText(container);
            } else if (attributeGroupDropdown) {
                this.updateAttributeGroupButtonTextAfterClear(
                    container,
                    attributeGroupDropdown
                );
                this.resetAttributeNames(container, attributeGroupDropdown);
            }
        } catch (error) {
            console.error(
                "Ошибка при обновлении названий после очистки:",
                error
            );
        }
    }

    /**
     * Обновляет текст кнопки производителя
     */
    private updateManufacturerButtonText(container: Element): void {
        const manufacturerButton = container.querySelector(
            ".catalog-filters__button--manufacturer"
        );
        if (!manufacturerButton) return;

        const buttonText = manufacturerButton.querySelector(
            ".catalog-filters__button-text"
        );
        if (!buttonText) return;

        // Подсчитываем выбранные производители
        const selectedManufacturers = container.querySelectorAll(
            'input[name="manufacturers[]"]:checked'
        );
        const count = selectedManufacturers.length;

        // Убираем существующий счетчик
        let countElement = buttonText.querySelector(".catalog-filters__count");
        if (countElement) {
            countElement.remove();
        }

        // Обновляем активность кнопки и добавляем счетчик если нужно
        if (count > 0) {
            manufacturerButton.classList.add("active");

            countElement = document.createElement("span");
            countElement.className = "catalog-filters__count";
            countElement.textContent = `(${count})`;
            buttonText.appendChild(countElement);
        } else {
            manufacturerButton.classList.remove("active");
        }
    }

    /**
     * Обновляет текст кнопки группы атрибутов
     */
    private updateAttributeGroupButtonText(
        container: Element,
        checkbox: HTMLInputElement
    ): void {
        // Найдем группу атрибутов, к которой относится этот чекбокс
        const attributePanel = checkbox.closest(
            ".catalog-filters__values-panel"
        );
        if (!attributePanel) return;

        const attributeDropdown = attributePanel.closest(
            ".catalog-filters__dropdown"
        );
        if (!attributeDropdown) return;

        const groupButton = attributeDropdown.querySelector(
            ".catalog-filters__button"
        );
        if (!groupButton) return;

        const buttonText = groupButton.querySelector(
            ".catalog-filters__button-text"
        );
        if (!buttonText) return;

        // Подсчитываем все выбранные атрибуты в этой группе
        const selectedAttributes = attributeDropdown.querySelectorAll(
            'input[type="checkbox"]:checked'
        );
        const count = selectedAttributes.length;

        // Убираем существующий счетчик
        let countElement = buttonText.querySelector(".catalog-filters__count");
        if (countElement) {
            countElement.remove();
        }

        // Обновляем активность кнопки и добавляем счетчик если нужно
        if (count > 0) {
            groupButton.classList.add("active");

            countElement = document.createElement("span");
            countElement.className = "catalog-filters__count";
            countElement.textContent = `(${count})`;
            buttonText.appendChild(countElement);
        } else {
            groupButton.classList.remove("active");
        }

        // Обновляем счетчик в подвале панели
        this.updatePanelFooterCount(attributeDropdown, count);
    }

    /**
     * Обновляет счетчик в подвале панели группы атрибутов
     */
    private updatePanelFooterCount(dropdown: Element, count: number): void {
        const footerCount = dropdown.querySelector(
            ".catalog-filters__total-count"
        );
        if (footerCount) {
            footerCount.textContent = `${count} выбрано`;
        }
    }

    /**
     * Обновляет счетчики во всех подвалах панелей групп атрибутов
     */
    private updateAllPanelFooterCounts(container: Element): void {
        const attributeDropdowns = container.querySelectorAll(
            '.catalog-filters__dropdown[data-filter-type="attribute_group"]'
        );

        attributeDropdowns.forEach((dropdown) => {
            const selectedCheckboxes = dropdown.querySelectorAll(
                'input[type="checkbox"]:checked'
            );
            const count = selectedCheckboxes.length;
            this.updatePanelFooterCount(dropdown, count);
        });
    }

    /**
     * Обновляет название активного атрибута в левой колонке
     */
    private updateActiveAttributeName(
        container: Element,
        checkbox: HTMLInputElement
    ): void {
        const attributePanel = checkbox.closest(
            ".catalog-filters__values-panel"
        ) as HTMLElement;
        if (!attributePanel) return;

        const attributeId = attributePanel.dataset.attributeFilterId;
        if (!attributeId) return;

        // Найдем соответствующий элемент атрибута в левой колонке
        const attributeItem = container.querySelector(
            `.catalog-filters__attribute-item[data-attribute-filter-id="${attributeId}"]`
        );
        if (!attributeItem) return;

        const attributeName = attributeItem.querySelector(
            ".catalog-filters__attribute-name"
        );
        if (!attributeName) return;

        // Подсчитываем выбранные значения для этого конкретного атрибута
        const selectedValues = attributePanel.querySelectorAll(
            'input[type="checkbox"]:checked'
        );
        const count = selectedValues.length;

        // Получаем базовое название атрибута (без счетчика)
        const baseNameText =
            attributeName.textContent?.replace(/\s*\(\d+\)$/, "") || "";

        // Убираем существующий span-счетчик если есть
        let countElement = attributeName.querySelector(
            ".catalog-filters__count"
        );
        if (countElement) {
            countElement.remove();
        }

        // Устанавливаем базовое название
        attributeName.textContent = baseNameText;

        if (count > 0) {
            // Создаем span с счетчиком
            countElement = document.createElement("span");
            countElement.className = "catalog-filters__count";
            countElement.textContent = `(${count})`;
            attributeName.appendChild(countElement);

            attributeItem.classList.add("selected");
        } else {
            attributeItem.classList.remove("selected");
        }
    }

    /**
     * Обновляет текст кнопки группы атрибутов после очистки всех фильтров
     */
    private updateAttributeGroupButtonTextAfterClear(
        container: Element,
        dropdown: Element
    ): void {
        // Ищем кнопку в родительском dropdown контейнере, а не внутри dropdown-menu
        const parentDropdown = dropdown.closest(".catalog-filters__dropdown");

        const groupButton = parentDropdown?.querySelector(
            ".catalog-filters__button"
        );
        if (!groupButton) return;

        const buttonText = groupButton.querySelector(
            ".catalog-filters__button-text"
        );
        if (!buttonText) return;

        // Убираем активность и счетчик
        groupButton.classList.remove("active");

        const countElement = buttonText.querySelector(
            ".catalog-filters__count"
        );
        if (countElement) {
            countElement.remove();
        }

        // Обновляем счетчик в подвале панели на 0
        this.updatePanelFooterCount(dropdown, 0);
    }

    /**
     * Сбрасывает названия всех атрибутов в группе
     */
    private resetAttributeNames(container: Element, dropdown: Element): void {
        const attributeItems = dropdown.querySelectorAll(
            ".catalog-filters__attribute-item"
        );

        attributeItems.forEach((item) => {
            const attributeName = item.querySelector(
                ".catalog-filters__attribute-name"
            );
            if (attributeName) {
                // Убираем span-счетчик если есть
                const countElement = attributeName.querySelector(
                    ".catalog-filters__count"
                );
                if (countElement) {
                    countElement.remove();
                }

                item.classList.remove("selected");
            }
        });
    }
}

// Создаем единственный экземпляр
export const catalogFiltersInitializer = new CatalogFiltersInitializer();

// Экспортируем для использования в глобальном инициализаторе
export default catalogFiltersInitializer;
