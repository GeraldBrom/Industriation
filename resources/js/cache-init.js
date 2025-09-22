// Ранняя инициализация кэша AJAX запросов
// Этот файл должен загружаться первым, до любых других JS модулей

// Импортируем axios и сразу делаем его глобальным
import axios from 'axios';
window.axios = axios;

// Устанавливаем базовые заголовки
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Устанавливаем токен авторизации при загрузке страницы, если он есть
const token = localStorage.getItem('auth_token');
if (token) {
    window.axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

// Кэш для AJAX запросов
class AjaxCache {
    constructor() {
        this.cache = new Map();
        this.storageKey = 'ajax_cache_data';
        this.loadFromStorage();
        this.defaultTTL = 5 * 60 * 1000; // 5 минут
        this.config = {
            '/api/catalog': 10 * 60 * 1000, // 10 минут для каталога
            '/api/search': 3 * 60 * 1000,   // 3 минуты для поиска
            '/api/filters': 15 * 60 * 1000, // 15 минут для фильтров
            '/api/categories': 30 * 60 * 1000, // 30 минут для категорий
            '/api/compare/products': 2 * 60 * 1000, // 2 минуты для сравнения
            '/api/wishlist/products': 2 * 60 * 1000, // 2 минуты для избранного
            '/api/manufacturers': 30 * 60 * 1000, // 30 минут для производителей
        };
        // Белый список POST запросов, которые можно кэшировать (безопасные операции чтения)
        this.postCacheableUrls = [
            '/api/compare/products',
            '/api/wishlist/products',
            '/api/catalog/products', // если есть POST поиск с фильтрами
            '/api/search',
        ];
    }

    getKey(config) {
        const url = config.url || '';
        const method = (config.method || 'get').toLowerCase();
        const params = JSON.stringify(config.params || {});
        const data = method === 'post' ? JSON.stringify(config.data || {}) : '';
        return `${method}:${url}:${params}:${data}`;
    }

    isPostCacheable(url) {
        return this.postCacheableUrls.some(pattern => url.includes(pattern));
    }

    getTTL(url) {
        for (const [pattern, ttl] of Object.entries(this.config)) {
            if (url.includes(pattern)) {
                return ttl;
            }
        }
        return this.defaultTTL;
    }

    get(key) {
        const cached = this.cache.get(key);
        if (!cached) return null;

        if (Date.now() > cached.expires) {
            this.cache.delete(key);
            return null;
        }

        return cached.data;
    }

    set(key, data, url) {
        const ttl = this.getTTL(url);
        this.cache.set(key, {
            data,
            expires: Date.now() + ttl
        });
        this.saveToStorage();
    }

    clear() {
        this.cache.clear();
        localStorage.removeItem(this.storageKey);
    }

    clearExpired() {
        const now = Date.now();
        for (const [key, value] of this.cache.entries()) {
            if (now > value.expires) {
                this.cache.delete(key);
            }
        }
        this.saveToStorage();
    }

    loadFromStorage() {
        try {
            const stored = localStorage.getItem(this.storageKey);
            if (stored) {
                const data = JSON.parse(stored);
                const now = Date.now();

                for (const [key, value] of Object.entries(data)) {
                    // Проверяем, не истёк ли срок
                    if (now < value.expires) {
                        this.cache.set(key, value);
                    }
                }
            }
        } catch (e) {
            console.warn('⚠️ Failed to load cache from localStorage:', e);
        }
    }

    saveToStorage() {
        try {
            const data = {};
            for (const [key, value] of this.cache.entries()) {
                data[key] = value;
            }
            localStorage.setItem(this.storageKey, JSON.stringify(data));
        } catch (e) {
            console.warn('⚠️ Failed to save cache to localStorage:', e);
        }
    }
}

// Создаем глобальный экземпляр кэша
window.ajaxCacheInstance = new AjaxCache();

// Очищаем устаревшие записи каждые 5 минут
setInterval(() => window.ajaxCacheInstance.clearExpired(), 5 * 60 * 1000);

// Перехватываем fetch сразу при загрузке
const originalFetch = window.fetch;
window.fetch = async (input, init = {}) => {
    const url = typeof input === 'string' ? input : input.url;
    const method = (init.method || 'GET').toLowerCase();
    const isCacheable = method === 'get' || (method === 'post' && window.ajaxCacheInstance.isPostCacheable(url));

    if (isCacheable) {
        // Создаем config объект похожий на axios
        const config = {
            url: url,
            method: method,
            params: {},
            data: init.body ? JSON.parse(init.body) : {}
        };

        const key = window.ajaxCacheInstance.getKey(config);
        const cached = window.ajaxCacheInstance.get(key);

        if (cached) {
            return new Response(JSON.stringify(cached), {
                status: 200,
                statusText: 'OK (cached)',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
        }

        // Выполняем запрос и кэшируем результат
        const response = await originalFetch(input, init);

        if (response.ok && response.status === 200) {
            const responseClone = response.clone();
            const data = await responseClone.json();

            window.ajaxCacheInstance.set(key, data, url);
        }

        return response;
    }

    return originalFetch(input, init);
};

// Глобальные методы для управления кэшем
window.ajaxCache = {
    clear: () => window.ajaxCacheInstance.clear(),
    clearExpired: () => window.ajaxCacheInstance.clearExpired(),
    getStats: () => ({
        size: window.ajaxCacheInstance.cache.size,
        entries: Array.from(window.ajaxCacheInstance.cache.keys())
    }),
    checkKey: (url, method = 'post', data = {}) => {
        const config = { url, method, params: {}, data };
        const key = window.ajaxCacheInstance.getKey(config);
        const cached = window.ajaxCacheInstance.get(key);
        return cached;
    }
};

// Настраиваем axios interceptors
window.axios.interceptors.request.use(config => {
    const method = (config.method || 'get').toLowerCase();
    const isCacheable = method === 'get' || (method === 'post' && window.ajaxCacheInstance.isPostCacheable(config.url));

    if (isCacheable && config.url) {
        // Создаем правильную структуру для ключа кэша
        let parsedData = {};
        try {
            parsedData = typeof config.data === 'string' ? JSON.parse(config.data) : (config.data || {});
        } catch (e) {
            parsedData = {};
        }

        const cacheConfig = {
            url: config.url,
            method: method,
            params: config.params || {},
            data: parsedData
        };

        const key = window.ajaxCacheInstance.getKey(cacheConfig);
        const cached = window.ajaxCacheInstance.get(key);

        // Debug POST запросов
        if (method === 'post') {
        }

        if (cached) {
            // Прерываем запрос и возвращаем Promise с кэшированными данными
            config.adapter = () => {
                return Promise.resolve({
                    data: cached,
                    status: 200,
                    statusText: 'OK (cached)',
                    headers: config.headers || {},
                    config,
                    request: {}
                });
            };
        }
    }

    return config;
});

window.axios.interceptors.response.use(
    response => {
        const config = response.config;

        // Сохраняем в кэш успешные запросы (GET или разрешенные POST)
        const method = (config.method || 'get').toLowerCase();
        const isCacheable = method === 'get' || (method === 'post' && window.ajaxCacheInstance.isPostCacheable(config.url));

        if (response.status === 200 && isCacheable && config.url) {
            // Создаем правильную структуру для ключа кэша
            let parsedData = {};
            try {
                parsedData = typeof config.data === 'string' ? JSON.parse(config.data) : (config.data || {});
            } catch (e) {
                parsedData = {};
            }

            const cacheConfig = {
                url: config.url,
                method: method,
                params: config.params || {},
                data: parsedData
            };

            const key = window.ajaxCacheInstance.getKey(cacheConfig);
            window.ajaxCacheInstance.set(key, response.data, config.url);
        }

        return response;
    },
    error => {
        return Promise.reject(error);
    }
);