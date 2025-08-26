document.addEventListener('DOMContentLoaded', function() {
    let currentPage = 1;
    let isLoading = false;
    
    const productsGrid = document.getElementById('products-grid');
    const loadingIndicator = document.getElementById('loading-indicator');
    
    if (!productsGrid) return;
    
    // Определяем есть ли еще страницы на основе количества товаров на текущей странице
    let hasMorePages = productsGrid.dataset.hasMorePages === 'true';
    
    // Функция для загрузки новых товаров
    async function loadMoreProducts() {
        if (isLoading || !hasMorePages) return;
        
        isLoading = true;
        if (loadingIndicator) {
            loadingIndicator.style.display = 'block';
        }
        
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('page', (currentPage + 1).toString());
            
            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            
            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();
            
            if (data.html && data.html.trim() !== '') {
                // Добавляем новые товары в сетку (HTML приходит с сервера)
                appendProductCards(data.html);
                
                currentPage++;
                // Проверяем есть ли еще страницы на основе ответа сервера
                hasMorePages = data.hasMorePages || false;
            } else {
                hasMorePages = false;
            }
            
        } catch (error) {
            console.error('Ошибка загрузки товаров:', error);
        } finally {
            isLoading = false;
            if (loadingIndicator) {
                loadingIndicator.style.display = 'none';
            }
        }
    }
    

    // Функция создания карточки товара (HTML будет приходить с сервера)
    function appendProductCards(productsHtml: string): void {
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = productsHtml;
        
        // Добавляем каждую карточку в сетку
        while (tempDiv.firstChild) {
            if (productsGrid) {
                productsGrid.appendChild(tempDiv.firstChild);
            }
        }
    }
    
    let currentObserver: IntersectionObserver | null = null;
    
    // Отслеживание прокрутки для определения когда загружать новые товары
    function initScrollObserver() {
        // Отключаем предыдущий observer если есть
        if (currentObserver) {
            currentObserver.disconnect();
        }
        
        if (!productsGrid) return;
        
        const productCards = productsGrid.children;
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
    
    // Инициализация наблюдения за прокруткой
    initScrollObserver();
});
