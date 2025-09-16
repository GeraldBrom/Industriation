# 🏗️ Архитектура системы фильтров каталога

## 🚀 Рефакторинг фронтенда - Производительная архитектура

**ПОЛНЫЙ РЕФАКТОРИНГ ЗАВЕРШЕН!** Фронтовая часть переписана с нуля по принципу Single Responsibility:

### Основные компоненты (9 специализированных классов)

```
resources/vue/presentation/services/
├── CatalogFiltersInitializer.refactored.ts    # Главный инициализатор (200 строк)
├── FilterEventHandlers.ts                     # Базовая обработка событий (300 строк)
├── PerformantFilterEventHandlers.ts          # Оптимизированные обработчики (400 строк)
├── FilterUrlManager.ts                       # Управление URL (200 строк)
├── FilterDomUpdater.ts                       # Обновление DOM (250 строк)
├── FilterProductUpdater.ts                   # Обновление товаров (150 строк)
└── EventManager.ts                  # Менеджер событий (200 строк)

resources/vue/composables/
└── useCatalogFilters.ts            # Оптимизированный composable (400 строк)

resources/vue/domain/services/
└── CatalogFilterService.ts         # Оптимизированный сервис (500 строк)

resources/vue/utils/
├── PerformanceMonitor.ts                     # Мониторинг производительности (400 строк)
└── FilterTestRunner.ts                       # Автоматическое тестирование (300 строк)
```

### Ключевые улучшения производительности

**Было:** Один монолитный файл 1500+ строк с смешанной логикой
**Стало:** 9 специализированных классов с четкими границами ответственности

- **🚀 Event Delegation** - один обработчик вместо множества listeners
- **⚡ Debouncing/Throttling** - для частых операций (200ms для URL, 300ms для AJAX)
- **🧠 Memoization** - кэширование вычислений в CatalogFilterService
- **🎨 Batch DOM** - минимизация reflow/repaint операций
- **📱 Lazy Loading** - отложенная инициализация компонентов
- **📊 Performance Monitoring** - автоматическое отслеживание узких мест

## 🎯 JavaScript Enhancement архитектура

**Гибридный подход без мерцания:**

- **✅ Серверный рендеринг** - Blade компонент отображается мгновенно
- **✅ Прогрессивные улучшения** - JavaScript добавляет интерактивность
- **✅ Нет мерцания** - фильтры видны сразу, без "Загрузка..."
- **✅ TypeScript типизация** - полная типизация всех компонентов
- **✅ Event Delegation** - эффективная обработка событий
- **✅ Performance Monitoring** - встроенный мониторинг производительности

### Детальная архитектура JavaScript Enhancement

#### ✅ Серверная разметка
- **`filters-bar.blade.php`** - полная HTML структура всех фильтров
- **Серверные данные** из `$filters` массива
- **Мгновенное отображение** без JavaScript

#### ✅ JavaScript улучшения
- **`CatalogFiltersInitializer.ts`** - подключение обработчиков к DOM
- **Обработчики кликов** для dropdown панелей
- **Управление состоянием** чекбоксов
- **Переключение атрибутов** в группах

#### ✅ Доменная архитектура
- **`CatalogFilter.ts`** - типы и интерфейсы
- **`CatalogFilterApplicationService.ts`** - бизнес-логика
- **`useCatalogFilters.ts`** - композабл (для будущего использования)

## 🔗 Прозрачная URL схема

**Кардинальное упрощение URL параметров:**

```diff
- Старая схема: /catalog/category?attributes[36587][]=73
                                  ↑ filter_id  ↑ value_id из JSON
+ Новая схема: /catalog/category?attributes[63812][]=127&manufacturers[]=1
                                  ↑ attribute_id ↑ реальное значение
```

**Преимущества:**
- **🔍 Прозрачность** - видны реальные значения атрибутов
- **🚀 Производительность** - прямые SQL запросы без JSON парсинга
- **🛠️ Отладка** - легко понять параметры в URL
- **📈 Масштабируемость** - простое добавление новых атрибутов

## 🏢 Доменная архитектура Backend

### Структура сервисов

#### Главный инициализатор (рефакторенный)

```typescript
export class CatalogFiltersInitializerRefactored {
  constructor(
    private eventHandlers: PerformantFilterEventHandlers,
    private urlManager: FilterUrlManager,
    private domUpdater: FilterDomUpdater,
    private performanceMonitor: PerformanceMonitor
  ) {}

  async initialize(): Promise<void> {
    // Инициализация всех компонентов
    await this.performanceMonitor.measureAsync('initialization', () => {
      return this.initializeAllComponents()
    })
  }
}
```

#### Основной сервис генерации Backend

```php
// App\Domain\Products\Domain\Services\FilterGenerationService
class FilterGenerationService
{
    public function __construct(
        private readonly AttributeUnitAnalyzer $unitAnalyzer,      // Анализ единиц измерения
        private readonly FilterTypeResolver $typeResolver,          // Определение типа фильтра
        private readonly FilterConfigurationService $configService, // Конфигурация исключений
        private readonly FilterCleanupService $cleanupService       // Очистка старых фильтров
    ) {}

    // 4 режима генерации фильтров
    public function generateFiltersForCategory(Category $category, FilterGenerationOptions $options): FilterGenerationResult
}
```

### Value Objects

```php
// Режимы генерации
enum FilterGenerationMode {
    case SMART;          // Умная стратегия (агрегированные → прямые)
    case DIRECT;         // Прямая генерация из атрибутов товаров
    case HUNDRED_PERCENT; // Генерация всех возможных фильтров
    case AGGREGATED;     // Агрегация из дочерних категорий
}

// Типы фильтров
enum FilterType {
    case SELECT;  // Список значений (чекбоксы/радиокнопки)
    case RANGE;   // Диапазон значений (слайдер)
    case GROUP;   // Группа связанных фильтров
}

// Единицы измерения
class FilterUnit {
    public function toString(): string;
    public function isEmpty(): bool;
    public static function fromString(string $unit): self;
}
```

### Специализированные сервисы

- **`AttributeUnitAnalyzer`** - анализ единиц измерения атрибутов (Вт, кг, мм)
- **`FilterTypeResolver`** - автоматическое определение типа фильтра на основе данных
- **`FilterConfigurationService`** - управление исключениями и лимитами фильтров
- **`FilterCleanupService`** - безопасное удаление старых фильтров
- **`FilterSyncService`** - синхронизация фильтров с группами атрибутов

## 🗄️ Репозиторий фильтрации

```php
// App\Domain\Catalog\Infrastructure\Repositories\EloquentFilterRepository
public function applyFilters(array $filters, int $categoryId, int $page = 1, int $perPage = 20): array
{
    $query = Product::with(['images', 'descriptions', 'categories'])
        ->whereHas('categories', function ($q) use ($categoryId) {
            $q->where('categories.id', $categoryId);
        });

    // Применение каждого типа фильтра
    foreach ($filters as $filterSlug => $filterValue) {
        $filter = ProductAttributeFilter::where('category_id', $categoryId)
            ->where('slug', $filterSlug)
            ->active()
            ->first();

        $this->applyFilterToQuery($query, $filter, $filterValue);
    }

    return [
        'products' => $products,
        'pagination' => [...],
        'applied_filters' => $filters,
        'category_id' => $categoryId,
    ];
}
```

## 📊 Структура данных фильтров (прозрачная)

```php
// Пример массива $filters передаваемого в blade (НОВАЯ СТРУКТУРА)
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
        'slug' => 'tech_specs',
        'group_id' => 6312,
        'is_active' => true,
        'selected_count' => 3,
        'attributes' => [
            [
                'attribute_id' => 63812,        // ← НОВОЕ: прямой ID атрибута
                'attribute_name' => 'Высота',
                'attribute_slug' => 'height',
                'attribute_type' => 'select',
                'attribute_unit' => 'мм',
                'values' => [
                    ['value' => '127', 'label' => '127 мм', 'count' => 5],
                    ['value' => '150', 'label' => '150 мм', 'count' => 12]
                ]
            ],
            [
                'attribute_id' => 63813,        // ← НОВОЕ: прямой ID атрибута
                'attribute_name' => 'Напряжение',
                'attribute_slug' => 'voltage',
                'attribute_type' => 'select',
                'attribute_unit' => 'В',
                'values' => [
                    ['value' => '220', 'label' => '220 В', 'count' => 8],
                    ['value' => '380', 'label' => '380 В', 'count' => 3]
                ]
            ]
        ]
    ]
]
```

## 🎨 Компоненты и файлы

### Backend архитектура (100% готова)

- **Рефакторенная фронтенд архитектура** (9 специализированных компонентов)
- **Доменная архитектура backend** с четырьмя режимами генерации
- **Value Objects** для типизации данных
- **AJAX фильтрация** с полной поддержкой
- **Репозиторий фильтров** с оптимизированными SQL запросами

### Стили CSS (100% готов)

- **Файл**: `resources/scss/components/filters/_catalog-filters.scss`
- **Подключение**: добавлен в `resources/scss/app.scss`
- **Базовые стили кнопок** - согласно дизайну Figma
- **Состояния кнопок**: обычные, активные, отключенные
- **Выпадающие панели** - стили для dropdown меню
- **Адаптивность** - мобильная версия для экранов <768px
- **Анимации** - плавное появление dropdown панелей

### Blade компонент (100% готов)

- **Файл**: `resources/views/components/catalog/filters-bar.blade.php`
- **Интеграция**: подключен в `resources/views/pages/catalog/catalog-page.blade.php`
- **HTML разметка** - полная структура всех типов фильтров
- **Иконки** - SVG иконки для каждого типа кнопки
- **Состояния кнопок**: обычные и активные (с счетчиками)
- **Accessibility** - правильные aria-атрибуты и семантика

## 🔄 Логика разделения фильтров

### Для всех категорий
- **Популярность** ✅
- **Все фильтры** ✅
- **Сестринские категории** ✅
- **Цена** ✅
- **Производитель** ✅

### Только для листовых категорий
- **Группы атрибутов** ✅

### Конфигурация
- **Файл конфигурации** - `config/filters.php` с настройками исключений
- **Модель ProductAttributeFilter** - связь с группами атрибутов через `attribute_group_id`

## 🚀 Высокопроизводительная интерактивность (100% готова)

- **✅ Event Delegation** - эффективная обработка всех кликов через один handler
- **✅ Dropdown панели** - оптимизированное раскрытие/закрытие с throttling
- **✅ Smart DOM Updates** - batch операции для минимизации reflow
- **✅ Чекбоксы производителей** - с debounced AJAX запросами
- **✅ Группы атрибутов** - оптимизированная двухколоночная структура
- **✅ Переключение атрибутов** - с мемоизацией состояний
- **✅ Кнопки управления** - "Очистить всё" и "Применить" с performance tracking
- **✅ Динамические названия** - real-time обновление названий и счетчиков
- **✅ URL предустановка** - автоматическое восстановление фильтров из URL
- **✅ Performance Metrics** - отслеживание времени выполнения операций