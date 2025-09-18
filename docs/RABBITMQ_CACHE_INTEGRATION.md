# Интеграция PageCacheService с RabbitMQ Job'ами

Система автоматической очистки кэша страниц при обновлении сущностей через RabbitMQ.

## 📋 Обзор

После обновления любой сущности через RabbitMQ (товары, категории, атрибуты), соответствующие страницы в кэше автоматически очищаются по тегам.

## 🔧 Интегрированные Job'ы

### Единичные Job'ы:

#### ProcessProductJob
- **События**: `product.created`, `product.updated`, `product.deleted`
- **Очищаемые теги**: `['products', 'catalog']`
- **Когда**: После создания, обновления или удаления товара

#### ProcessCategoryJob  
- **События**: `category.created`, `category.updated`, `category.deleted`
- **Очищаемые теги**: `['categories', 'catalog']`
- **Когда**: После создания, обновления или удаления категории

#### ProcessAttributeJob
- **События**: `attribute.created`, `attribute.updated`, `attribute.deleted`
- **Очищаемые теги**: `['filters', 'catalog']`
- **Когда**: После создания, обновления или удаления атрибута

#### ProcessAttributeGroupJob
- **События**: `attribute_group.created`, `attribute_group.updated`, `attribute_group.deleted`
- **Очищаемые теги**: `['filters', 'catalog']`
- **Когда**: После создания, обновления или удаления группы атрибутов

### Batch Job'ы:

#### ProcessCategoriesBatchJob
- **События**: `category.created.batch`, `category.updated.batch`
- **Очищаемые теги**: `['categories', 'catalog']`
- **Когда**: После обработки всего батча категорий

#### ProcessAttributesBatchJob
- **События**: `attribute.created.batch`, `attribute.updated.batch`
- **Очищаемые теги**: `['filters', 'catalog']`
- **Когда**: После обработки всего батча атрибутов

#### ProcessAttributeGroupsBatchJob
- **События**: `attribute_group.created.batch`, `attribute_group.updated.batch`
- **Очищаемые теги**: `['filters', 'catalog']`
- **Когда**: После обработки всего батча групп атрибутов

#### ProcessProductAttributeValuesBatchJob
- **События**: `product.attributes.created.batch`, `product.attributes.updated.batch`
- **Очищаемые теги**: `['products', 'catalog', 'filters']`
- **Когда**: После обновления атрибутов у группы товаров

## 🚀 Принцип работы

1. **Инжекция сервиса**: PageCacheService инжектируется в каждый Job через `app(PageCacheService::class)`

2. **Очистка кэша**: После успешной обработки события вызывается `$this->pageCacheService->clearByTags($tags)`

3. **Теги**: Используются соответствующие теги для селективной очистки:
   - `products` - для товаров
   - `categories` - для категорий  
   - `filters` - для атрибутов и групп атрибутов
   - `catalog` - общий тег для каталога

## ⚡ Автоматизация

Очистка кэша происходит **автоматически** без дополнительной настройки:
- При обработке RabbitMQ событий
- Только после **успешной** обработки события
- С соответствующими тегами для типа сущности

## 📊 Мониторинг

Используйте команду для просмотра статистики кэша:

```bash
php artisan page-cache stats
```

## 🔍 Логирование

Все операции очистки кэша логируются через PageCacheService с детальной информацией о:
- Очищенных тегах
- Количестве удаленных ключей
- Времени выполнения

## 🎯 Результат

- ✅ Автоматическая инвалидация кэша при изменении данных
- ✅ Селективная очистка только связанных страниц
- ✅ Поддержка как единичных, так и batch операций
- ✅ Нет необходимости в ручной очистке кэша
- ✅ Консистентность данных между кэшем и базой
