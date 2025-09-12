document.addEventListener('DOMContentLoaded', function() {
    const productsGrid = document.getElementById('products-grid');
    const loadingIndicator = document.getElementById('loading-indicator');
    const callUsContainer = document.getElementById('call-us-catalog-container');
    
    if (!productsGrid) return;
    
    // Глобальное состояние пагинации (интеграция с системой фильтров)
    if (typeof window !== 'undefined' && !(window as any).catalogPagination) {
        (window as any).catalogPagination = {
            currentPage: 1,
            isLoading: false,
            callUsComponentShown: !!callUsContainer,
            hasMorePages: productsGrid.dataset.hasMorePages === 'true'
        }
    }
    
    // Локальные переменные для удобства
    let currentPage = (window as any).catalogPagination.currentPage;
    let isLoading = (window as any).catalogPagination.isLoading;
    let callUsComponentShown = (window as any).catalogPagination.callUsComponentShown;
    let hasMorePages = (window as any).catalogPagination.hasMorePages;
    
    // Проверяем, показан ли уже компонент "Связаться с менеджером"
    if (callUsContainer) {
        callUsComponentShown = true;
    }
    
    // Функция для загрузки новых товаров (с поддержкой фильтров)
    async function loadMoreProducts() {
        if (isLoading || !hasMorePages) return;
        
        isLoading = true;
        (window as any).catalogPagination.isLoading = true;
        
        if (loadingIndicator) {
            loadingIndicator.style.display = 'block';
        }
        
        try {
            // Используем текущий URL со всеми параметрами фильтров
            const url = new URL(window.location.href);
            url.searchParams.set('page', (currentPage + 1).toString());
            
            console.log('📄 Загрузка страницы:', currentPage + 1, 'URL:', url.toString());
            
            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();
            
            if (data.html && data.html.trim() !== '') {
                // Добавляем новые товары в сетку
                appendProductCards(data.html);
                
                currentPage++;
                (window as any).catalogPagination.currentPage = currentPage;
                
                // Проверяем есть ли еще страницы на основе ответа сервера
                hasMorePages = data.hasMorePages || false;
                (window as any).catalogPagination.hasMorePages = hasMorePages;
                
                console.log('✅ Загружена страница', currentPage, ', есть еще страницы:', hasMorePages);
            } else {
                hasMorePages = false;
                (window as any).catalogPagination.hasMorePages = false;
                console.log('❌ Больше товаров нет');
            }
            
        } catch (error) {
            console.error('Ошибка загрузки товаров:', error);
        } finally {
            isLoading = false;
            (window as any).catalogPagination.isLoading = false;
            
            if (loadingIndicator) {
                loadingIndicator.style.display = 'none';
            }
        }
    }
    

    // Функция добавления HTML товаров (с поддержкой полной структуры от сервера)
    function appendProductCards(productsHtml: string): void {
        console.log('📦 Добавляем новые товары, HTML длина:', productsHtml.length);
        
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = productsHtml;
        
        // Проверяем, что именно пришло с сервера
        const serverGrids = tempDiv.querySelectorAll('.catalog-products-grid');
        const serverComponents = tempDiv.querySelectorAll('#call-us-catalog-container, #our-features-catalog-container');
        
        if (serverGrids.length > 0) {
            // Сервер вернул полную структуру с сетками и компонентами
            console.log('📦 Сервер вернул полную структуру с', serverGrids.length, 'сетками и', serverComponents.length, 'компонентами');
            
            const productsContainer = productsGrid?.parentElement;
            if (productsContainer) {
                // Добавляем все элементы (сетки и компоненты) в правильном порядке
                while (tempDiv.firstChild) {
                    productsContainer.appendChild(tempDiv.firstChild);
                }
                
                // Обновляем состояние компонентов
                if (document.getElementById('call-us-catalog-container')) {
                    callUsComponentShown = true;
                    (window as any).catalogPagination.callUsComponentShown = true;
                }
            }
        } else {
            // Сервер вернул только карточки товаров - добавляем их в последнюю активную сетку
            console.log('📦 Сервер вернул только карточки товаров');
            
            // Определяем, в какую сетку добавлять товары
            let targetGrid = productsGrid;
            const continuedGrid = document.getElementById('products-grid-continued');
            const continuedGrid2 = document.getElementById('products-grid-continued-2');
            
            // Выбираем последнюю доступную сетку
            if (continuedGrid2) {
                targetGrid = continuedGrid2;
            } else if (continuedGrid && callUsComponentShown) {
                targetGrid = continuedGrid;
            }
            
            // Добавляем каждую карточку в сетку
            let addedCount = 0;
            while (tempDiv.firstChild) {
                if (targetGrid) {
                    targetGrid.appendChild(tempDiv.firstChild);
                    addedCount++;
                }
            }
            
            console.log('📦 Добавлено', addedCount, 'карточек в сетку:', targetGrid?.id || 'products-grid');
        }
    }
    
    // Функция для показа компонента "Связаться с менеджером"
    function showCallUsComponent(): void {
        if (callUsComponentShown) return;
        
        const productsContainer = productsGrid?.parentElement;
        if (!productsContainer) return;
        
        // Создаем контейнер для компонента
        const callUsDiv = document.createElement('div');
        callUsDiv.id = 'call-us-catalog-container';
        callUsDiv.innerHTML = `
            <div class="call-us-catalog">
                <div class="call-us-catalog__container">
                    <div class="call-us-catalog__content">
                        <div class="call-us-catalog__text">
                            <h3 class="call-us-catalog__title">Не можете найти нужные комплектующие?</h3>
                            <p class="call-us-catalog__description">
                                Расскажите нам о вашем запросе — мы подберём точный аналог за пару минут.
                            </p>
                        </div>
                        <div class="call-us-catalog__action">
                            <button class="call-us-catalog__button" type="button">
                                <svg class="call-us-catalog__icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M13.492 1.6665H6.50866C3.47533 1.6665 1.66699 3.47484 1.66699 6.50817V13.4832C1.66699 16.5248 3.47533 18.3332 6.50866 18.3332H13.4837C16.517 18.3332 18.3253 16.5248 18.3253 13.4915V6.50817C18.3337 3.47484 16.5253 1.6665 13.492 1.6665ZM8.00033 13.4998C8.00033 14.3248 7.32533 14.9998 6.50033 14.9998C5.67533 14.9998 5.00033 14.3248 5.00033 13.4998C5.00033 12.6748 5.67533 11.9998 6.50033 11.9998H7.16699C7.62533 11.9998 8.00033 12.3748 8.00033 12.8332V13.4998ZM8.00033 7.1665C8.00033 7.62484 7.62533 7.99984 7.16699 7.99984H6.50033C5.67533 7.99984 5.00033 7.32484 5.00033 6.49984C5.00033 5.67484 5.67533 4.99984 6.50033 4.99984C7.32533 4.99984 8.00033 5.67484 8.00033 6.49984V7.1665ZM11.792 11.0415C11.792 11.4498 11.4587 11.7915 11.042 11.7915H8.95033C8.54199 11.7915 8.20033 11.4582 8.20033 11.0415V8.94984C8.20033 8.5415 8.53366 8.19984 8.95033 8.19984H11.042C11.4503 8.19984 11.792 8.53317 11.792 8.94984V11.0415ZM13.5003 14.9998C12.6753 14.9998 12.0003 14.3248 12.0003 13.4998V12.8332C12.0003 12.3748 12.3753 11.9998 12.8337 11.9998H13.5003C14.3253 11.9998 15.0003 12.6748 15.0003 13.4998C15.0003 14.3248 14.3253 14.9998 13.5003 14.9998ZM13.5003 7.99984H12.8337C12.3753 7.99984 12.0003 7.62484 12.0003 7.1665V6.49984C12.0003 5.67484 12.6753 4.99984 13.5003 4.99984C14.3253 4.99984 15.0003 5.67484 15.0003 6.49984C15.0003 7.32484 14.3253 7.99984 13.5003 7.99984Z" fill="currentColor"/>
                                </svg>
                                <span class="call-us-catalog__button-text">Связаться с менеджером</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Вставляем компонент после сетки товаров
        productsContainer.insertBefore(callUsDiv, productsGrid.nextSibling);
        callUsComponentShown = true;
    }
    
    let currentObserver: IntersectionObserver | null = null;
    
    // Отслеживание прокрутки для определения когда загружать новые товары
    function initScrollObserver() {
        // Отключаем предыдущий observer если есть
        if (currentObserver) {
            currentObserver.disconnect();
        }
        
        if (!productsGrid) return;
        
        // Определяем, какую сетку использовать для наблюдения (последнюю активную)
        const continuedGrid = document.getElementById('products-grid-continued');
        const continuedGrid2 = document.getElementById('products-grid-continued-2');
        
        let activeGrid = productsGrid;
        if (continuedGrid2) {
            activeGrid = continuedGrid2;
        } else if (continuedGrid && callUsComponentShown) {
            activeGrid = continuedGrid;
        }
        
        const productCards = activeGrid.children;
        if (productCards.length === 0) return;
        
        // Получаем последние 10 товаров для отслеживания
        const lastTenProducts = Array.from(productCards).slice(-10);
        
        // Создаем новый observer
        currentObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && hasMorePages && !isLoading) {
                    loadMoreProducts().then(() => {
                        // Переинициализируем наблюдение после загрузки новых товаров
                        setTimeout(initScrollObserver, 100);
                    });
                }
            });
        }, {
            rootMargin: '100px' // Загружаем за 100px до появления элемента
        });
        
        // Наблюдаем за последними 10 товарами
        lastTenProducts.forEach(product => {
            if (currentObserver) {
                currentObserver.observe(product);
            }
        });
    }
    
    // Обработчик события сброса пагинации от системы фильтров
    document.addEventListener('catalog:pagination:reset', function(event: any) {
        console.log('🔄 Получено событие сброса пагинации от фильтров:', event.detail);
        
        // Обновляем локальные переменные из глобального состояния
        currentPage = (window as any).catalogPagination.currentPage;
        isLoading = (window as any).catalogPagination.isLoading;
        callUsComponentShown = (window as any).catalogPagination.callUsComponentShown;
        hasMorePages = (window as any).catalogPagination.hasMorePages;
        
        // Переинициализируем наблюдение за скроллом
        setTimeout(() => {
            initScrollObserver();
        }, 500); // Небольшая задержка для завершения обновления DOM
    });

    // Инициализация наблюдения за прокруткой
    initScrollObserver();
});
