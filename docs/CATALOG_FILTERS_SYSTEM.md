# Система фильтров каталога

## 🎯 Обзор

Система фильтров предназначена для быстрой навигации по каталогу товаров согласно дизайну Figma. Отображается над блоком товаров в виде кнопок фильтрации в две строки.

## 📊 Текущий статус реализации

### ✅ Что уже реализовано

#### Backend (100% готов)
- **Контроллер `CatalogWebController`** - логика сбора данных фильтров
- **Методы сбора фильтров**:
  - `buildFiltersData()` - основная логика формирования фильтров
  - `getSiblingCategories()` - получение сестринских категорий
  - `getManufacturers()` - фильтр производителей
  - `getAttributeGroups()` - группы атрибутов из `product_attribute_filters`
- **Конфигурация** - файл `config/filters.php` с настройками исключений
- **Передача данных** - массив `$filters` передается в blade шаблон

#### Blade компонент (80% готов)
- **Файл**: `resources/views/components/catalog/filters-bar.blade.php`
- **Интеграция**: подключен в `resources/views/pages/catalog/catalog-page.blade.php`
- **Структура HTML** - базовая разметка кнопок фильтров
- **Состояния кнопок**: обычные и активные (с синей границей и счетчиком)

### ❌ Что НЕ реализовано

#### Стили CSS (0% готов)
- **Отсутствуют стили** для `.catalog-filters` и подклассов
- **Нет адаптивности** под мобильные устройства
- **Отсутствует анимация** активации фильтров
- **Нет стилей** для выпадающих панелей

#### JavaScript/Vue компоненты (0% готов)
- **Нет обработчиков кликов** по кнопкам фильтров
- **Отсутствуют выпадающие панели** с содержимым фильтров
- **Нет логики фильтрации** товаров через AJAX
- **Отсутствует состояние** выбранных фильтров
- **Нет интеграции** с Vue.js экосистемой проекта

#### Функциональность (30% готов)
- **Кнопка "Все фильтры"** - только заглушка
- **Фильтр "Цена"** - заблокирован (`disabled: true`)
- **Применение фильтров** - не работает
- **URL с параметрами** - не поддерживается

## 🏗️ Архитектура системы

### Структура данных фильтров

```php
// Пример массива $filters передаваемого в blade
[
    [
        'type' => 'sort',
        'name' => 'По популярности',
        'slug' => 'popularity',
        'is_active' => false,
        'options' => []
    ],
    [
        'type' => 'all_filters',
        'name' => 'Все фильтры',
        'slug' => 'all_filters',
        'is_active' => false,
        'options' => []
    ],
    [
        'type' => 'category',
        'name' => 'Пневматические фитинги',
        'slug' => 'categories',
        'is_active' => false,
        'options' => [
            ['id' => 123, 'name' => 'Угольники', 'url' => '/ugolniki'],
            ['id' => 124, 'name' => 'Тройники', 'url' => '/troyniki']
        ]
    ],
    [
        'type' => 'manufacturer',
        'name' => 'Производитель (15)',
        'slug' => 'manufacturer',
        'is_active' => true,
        'selected_count' => 15,
        'options' => [
            ['id' => 1, 'name' => 'Festo', 'count' => 1500],
            ['id' => 2, 'name' => 'SMC', 'count' => 1200]
        ]
    ],
    [
        'type' => 'attribute_group',
        'name' => 'Технические характеристики (3)',
        'slug' => 'attr_45',
        'group_id' => 45,
        'is_active' => true,
        'selected_count' => 3,
        'options' => [
            ['value' => '16', 'label' => '16 бар', 'count' => 450],
            ['value' => '25', 'label' => '25 бар', 'count' => 320]
        ]
    ]
]
```

### Типы фильтров

1. **sort** - Сортировка "По популярности"
2. **all_filters** - Кнопка "Все фильтры" (модальное окно)
3. **category** - Текущая категория + сестринские
4. **price** - Ценовой диапазон (пока заблокирован)
5. **manufacturer** - Фильтр производителей
6. **attribute_group** - Группы атрибутов из `product_attribute_filters`

## 🎨 Дизайн согласно Figma

### Расположение фильтров
- **Местоположение**: Над блоком `catalog-page__products-container`
- **Контейнер**: Внутри `catalog-page__products` 
- **Структура**: Две строки кнопок

### Внешний вид кнопок

#### Обычные кнопки
- **Фон**: Белый
- **Текст**: Серый
- **Граница**: Серая тонкая

#### Активные кнопки
- **Фон**: Белый
- **Текст**: Синий (#009afe)
- **Граница**: Синяя (#009afe)
- **Счетчик**: В скобках после названия

### Выпадающие панели

По дизайну Figma при клике на кнопки открываются разные типы панелей:

1. **"По популярности"** - Список радиокнопок:
   - По популярности (выбран)
   - Сначала дешевые  
   - Сначала дорогие
   - По срокам поставки

2. **"Категория"** - Навигация с стрелкой "назад":
   - Заголовок с родительской категорией
   - Список дочерних категорий

3. **"Производитель"** - Поиск + список чекбоксов:
   - Поле поиска "Найти бренд"
   - Скроллируемый список производителей
   - Чекбоксы для выбора
   - Кнопка "Готово"

4. **"Группы атрибутов"** - Сложная структура:
   - Левая панель с группировкой атрибутов
   - Правая панель со значениями  
   - Счетчики товаров для каждого значения
   - Кнопки "Очистить всё" и "Применить все фильтры"

## 📋 План реализации

### Этап 1: CSS стили (1-2 дня)

#### Базовые стили кнопок
```scss
// resources/scss/components/_catalog-filters.scss
.catalog-filters {
    margin-bottom: 2rem;
    
    &__container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1rem;
    }
    
    &__buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
        
        &:last-child {
            margin-bottom: 0;
        }
    }
    
    &__button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
        
        &:hover {
            border-color: #d1d5db;
        }
        
        &.active {
            color: #009afe;
            border-color: #009afe;
            
            .catalog-filters__button-counter {
                color: #009afe;
            }
        }
        
        &[disabled] {
            opacity: 0.5;
            cursor: not-allowed;
        }
    }
    
    &__button-text {
        // Базовые стили текста
    }
    
    &__button-counter {
        font-weight: 500;
    }
}

// Выпадающие панели
.catalog-filters-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    z-index: 1000;
    min-width: 250px;
    max-width: 500px;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
    padding: 1rem;
    
    // Специфичные стили для разных типов панелей
    
    &--sort {
        min-width: 200px;
    }
    
    &--manufacturer {
        min-width: 300px;
        max-height: 400px;
    }
    
    &--attributes {
        min-width: 400px;
        display: flex;
    }
}
```

#### Адаптивность
```scss
@media (max-width: 768px) {
    .catalog-filters {
        &__buttons {
            gap: 0.5rem;
        }
        
        &__button {
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
        }
    }
    
    .catalog-filters-dropdown {
        position: fixed;
        top: auto;
        bottom: 0;
        left: 0;
        right: 0;
        max-width: none;
        border-radius: 1rem 1rem 0 0;
        max-height: 80vh;
        overflow-y: auto;
    }
}
```

### Этап 2: JavaScript логика (2-3 дня)

#### Базовый класс управления фильтрами
```javascript
// resources/js/catalog/FiltersManager.js
class FiltersManager {
    constructor(container) {
        this.container = container;
        this.activeDropdown = null;
        this.selectedFilters = {};
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadInitialState();
    }
    
    bindEvents() {
        // Обработчики кликов по кнопкам
        this.container.addEventListener('click', (e) => {
            const button = e.target.closest('.catalog-filters__button');
            if (!button) return;
            
            e.preventDefault();
            this.handleFilterClick(button);
        });
        
        // Закрытие выпадающих панелей при клике вне
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.catalog-filters')) {
                this.closeAllDropdowns();
            }
        });
    }
    
    handleFilterClick(button) {
        const type = button.dataset.filterType;
        const slug = button.dataset.filterSlug;
        
        // Закрываем другие выпадающие панели
        this.closeAllDropdowns();
        
        switch (type) {
            case 'sort':
                this.openSortDropdown(button);
                break;
            case 'manufacturer':
                this.openManufacturerDropdown(button);
                break;
            case 'attribute_group':
                this.openAttributeGroupDropdown(button);
                break;
            case 'category':
                this.openCategoryDropdown(button);
                break;
            case 'all_filters':
                this.openAllFiltersModal();
                break;
        }
    }
    
    openSortDropdown(button) {
        // Реализация выпадающей панели сортировки
    }
    
    openManufacturerDropdown(button) {
        // Реализация панели производителей
    }
    
    applyFilters(filters) {
        // AJAX запрос для применения фильтров
        this.fetchFilteredProducts(filters);
    }
    
    async fetchFilteredProducts(filters) {
        const params = new URLSearchParams(filters);
        
        try {
            const response = await fetch(`${window.location.pathname}?${params}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            this.updateProductsGrid(data.html);
            this.updateUrl(filters);
        } catch (error) {
            console.error('Error filtering products:', error);
        }
    }
    
    updateProductsGrid(html) {
        const grid = document.getElementById('products-grid');
        grid.innerHTML = html;
    }
}
```

#### Инициализация
```javascript
// resources/js/app.js
document.addEventListener('DOMContentLoaded', () => {
    const filtersContainer = document.querySelector('.catalog-filters');
    if (filtersContainer) {
        new FiltersManager(filtersContainer);
    }
});
```

### Этап 3: Vue компоненты для панелей (3-4 дня)

#### Компонент сортировки
```vue
<!-- resources/vue/components/catalog/SortDropdown.vue -->
<template>
    <div class="sort-dropdown">
        <div class="sort-option" v-for="option in options" :key="option.value">
            <label class="sort-option__label">
                <input 
                    type="radio" 
                    :value="option.value"
                    v-model="selectedSort"
                    @change="$emit('sort-changed', option.value)"
                >
                <span class="sort-option__text">{{ option.label }}</span>
            </label>
        </div>
    </div>
</template>

<script>
export default {
    name: 'SortDropdown',
    props: {
        options: Array,
        currentSort: String
    },
    data() {
        return {
            selectedSort: this.currentSort
        }
    },
    emits: ['sort-changed']
}
</script>
```

#### Компонент производителей
```vue
<!-- resources/vue/components/catalog/ManufacturerDropdown.vue -->
<template>
    <div class="manufacturer-dropdown">
        <div class="manufacturer-dropdown__search">
            <input 
                type="text" 
                v-model="searchQuery"
                placeholder="Найти бренд"
                class="manufacturer-dropdown__search-input"
            >
        </div>
        
        <div class="manufacturer-dropdown__list">
            <label 
                v-for="manufacturer in filteredManufacturers" 
                :key="manufacturer.id"
                class="manufacturer-option"
            >
                <input 
                    type="checkbox" 
                    :value="manufacturer.id"
                    v-model="selectedManufacturers"
                >
                <span class="manufacturer-option__name">{{ manufacturer.name }}</span>
                <span class="manufacturer-option__count">({{ manufacturer.count }})</span>
            </label>
        </div>
        
        <div class="manufacturer-dropdown__actions">
            <button 
                @click="$emit('apply', selectedManufacturers)"
                class="btn btn--primary"
            >
                Готово
            </button>
        </div>
    </div>
</template>

<script>
export default {
    name: 'ManufacturerDropdown',
    props: {
        manufacturers: Array,
        selected: Array
    },
    data() {
        return {
            searchQuery: '',
            selectedManufacturers: [...this.selected]
        }
    },
    computed: {
        filteredManufacturers() {
            if (!this.searchQuery) return this.manufacturers;
            
            return this.manufacturers.filter(m => 
                m.name.toLowerCase().includes(this.searchQuery.toLowerCase())
            );
        }
    },
    emits: ['apply']
}
</script>
```

### Этап 4: Интеграция и полировка (2-3 дня)

#### Backend доработки
```php
// Добавление в CatalogWebController для AJAX
public function filterProducts(Request $request)
{
    $filters = $request->get('filters', []);
    $categoryId = $request->get('category_id');
    
    // Применяем фильтры к запросу товаров
    $products = $this->applyFiltersToProducts($categoryId, $filters);
    
    if ($request->ajax()) {
        return response()->json([
            'html' => view('partials.products-grid', compact('products'))->render(),
            'total' => $products->total(),
            'hasMorePages' => $products->hasMorePages()
        ]);
    }
    
    // Обычный ответ для non-AJAX запросов
    return view('pages.catalog.catalog-page', compact('products', 'filters'));
}
```

#### URL параметры и SEO
```javascript
// Обновление URL без перезагрузки страницы
updateUrl(filters) {
    const url = new URL(window.location);
    
    // Очищаем старые параметры фильтров
    url.searchParams.delete('manufacturers');
    url.searchParams.delete('attributes');
    url.searchParams.delete('sort');
    
    // Добавляем новые параметры
    Object.entries(filters).forEach(([key, value]) => {
        if (value) {
            url.searchParams.set(key, value);
        }
    });
    
    history.pushState({}, '', url);
}
```

## 🔧 Техническая реализация

### Структура файлов

```
resources/
├── scss/
│   └── components/
│       └── _catalog-filters.scss
├── js/
│   └── catalog/
│       ├── FiltersManager.js
│       └── filters-init.js
└── vue/
    └── components/
        └── catalog/
            ├── SortDropdown.vue
            ├── ManufacturerDropdown.vue
            ├── CategoryDropdown.vue
            ├── AttributeGroupDropdown.vue
            └── AllFiltersModal.vue
```

### Зависимости

#### CSS
- Подключение в `resources/scss/app.scss`:
```scss
@import 'components/catalog-filters';
```

#### JavaScript
- Подключение в `resources/js/app.js`:
```javascript
import './catalog/filters-init';
```

#### Vue компоненты
- Регистрация в системе инициализации Vue компонентов

### Интеграция с существующей системой

#### Инициализатор фильтров
```typescript
// resources/vue/presentation/services/FiltersInitializer.ts
export class FiltersInitializer {
    static init(): void {
        // Поиск контейнеров с фильтрами
        const containers = document.querySelectorAll('[data-filters-container]');
        
        containers.forEach(container => {
            // Инициализация Vue приложения для каждого контейнера
            this.mountFiltersApp(container);
        });
    }
    
    private static mountFiltersApp(container: Element): void {
        const app = createApp({
            // Корневой компонент фильтров
        });
        
        app.mount(container);
    }
}
```

## 📊 Производительность

### Кэширование фильтров
- Результаты `buildFiltersData()` кэшируются на 15 минут
- Обновление кэша при изменении товаров/атрибутов
- Использование Laravel Cache для быстрого доступа

### AJAX оптимизация
- Дебаунсинг запросов при быстром изменении фильтров
- Показ индикатора загрузки
- Отмена предыдущих запросов при новых

### SEO соображения
- Сохранение фильтров в URL параметрах
- Поддержка истории браузера
- Meta теги для индексации отфильтрованных страниц

## 🚧 Известные ограничения

### Текущие
1. **Фильтр "Цена"** - отключен, требует отдельной реализации
2. **"Все фильтры"** - только заглушка кнопки
3. **Мобильная адаптация** - требует доработки
4. **Счетчики товаров** - не обновляются динамически

### Планируемые к решению
1. **Виртуализация списков** - для больших списков производителей
2. **Кэширование на фронтенде** - LocalStorage для выбранных фильтров
3. **A/B тестирование** - разные варианты UI фильтров
4. **Аналитика** - отслеживание популярности фильтров

## 🎯 Следующие шаги

### Немедленные задачи
1. **Создать CSS стили** согласно дизайну Figma
2. **Реализовать JavaScript обработчики** кликов по кнопкам  
3. **Создать базовые Vue компоненты** для выпадающих панелей
4. **Протестировать** на реальных данных

### Краткосрочные задачи
1. **Добавить AJAX фильтрацию** товаров
2. **Реализовать URL параметры** для SEO
3. **Оптимизировать производительность** запросов
4. **Добавить мобильную адаптацию**

### Долгосрочные задачи  
1. **Интегрировать с поисковой системой** Elasticsearch
2. **Добавить аналитику** использования фильтров
3. **Реализовать A/B тестирование** разных UI подходов
4. **Создать админку** для управления фильтрами

---

## 📝 Заключение

**Статус**: Backend готов на 100%, Frontend на 20% (только HTML разметка)

**Время до MVP**: 1-2 недели разработки (CSS + JavaScript + базовые Vue компоненты)

**Время до полной реализации**: 3-4 недели (включая все выпадающие панели, AJAX, оптимизация)

Система спроектирована с учетом масштабируемости и производительности, готова к интеграции с существующей архитектурой проекта.
