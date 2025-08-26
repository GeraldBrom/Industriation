# Queue Infrastructure

Этот каталог содержит инфраструктурный слой для работы с очередями согласно принципам DDD.

## Структура

```
Infrastructure/Queue/
├── Jobs/                          # Инфраструктурные Job классы
│   ├── UpdateCategoryFiltersJob.php        # Обновление кэша фильтров категорий
│   ├── SendProductsBatchJob.php            # Compatibility layer для CMS Public
│   └── RabbitMQ/                          # Jobs специфичные для RabbitMQ
│       └── ProcessProductsBatchJob.php     # Пакетная обработка продуктов
└── README.md                      # Этот файл
```

## Принципы DDD в структуре Jobs

### Инфраструктурная ответственность
Jobs находятся в инфраструктурном слое, поскольку они:
- Отвечают за механизм доставки задач
- Содержат технические детали (retry, timeout, queue routing)
- Зависят от конкретной реализации фреймворка (Laravel Queue)

### Разделение ответственности
- **Jobs** - только инфраструктурная логика (dispatch, handle, error handling)
- **Application Services** - бизнес-логика (FilterCacheService, ProductSyncService)
- **Domain Services** - доменная логика

### Пример правильной архитектуры

```php
// Infrastructure/Queue/Jobs/UpdateCategoryFiltersJob.php
class UpdateCategoryFiltersJob implements ShouldQueue
{
    public function handle(FilterCacheService $filterCacheService): void
    {
        // Только вызов доменного сервиса
        $filterCacheService->rebuildCategoryFiltersCache($this->categoryId);
    }
}

// Domain/Products/Application/Services/FilterCacheService.php  
class FilterCacheService
{
    public function rebuildCategoryFiltersCache(int $categoryId): void
    {
        // Вся бизнес-логика здесь
        DB::transaction(function () use ($categoryId) {
            // ... сложная логика кэширования
        });
    }
}
```

## Использование

### Dispatch Jobs
```php
use App\Infrastructure\Queue\Jobs\UpdateCategoryFiltersJob;

// Из контроллеров или других мест
UpdateCategoryFiltersJob::dispatch($categoryId);
```

### Тестирование
Jobs тестируются на уровне интеграции с Application Services:
```php
// Тестируем что Job правильно вызывает сервис
$job = new UpdateCategoryFiltersJob($categoryId);
$job->handle(app(FilterCacheService::class));
```

## Миграция старых Jobs

При переносе существующих Jobs из `app/Jobs/`:

1. **Переместить файл** в `app/Infrastructure/Queue/Jobs/`
2. **Изменить namespace** на `App\Infrastructure\Queue\Jobs`
3. **Извлечь бизнес-логику** в Application Services 
4. **Обновить импорты** во всех местах использования
5. **Обновить тесты** для новых путей

## Backward Compatibility

Для совместимости с внешними системами (CMS Public) сохраняются compatibility Jobs:
- `SendProductsBatchJob` - перенаправляет на `ProcessProductsBatchJob`

Эти классы будут удалены после полной миграции внешних систем.