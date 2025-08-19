# API документация

## 🎯 Обзор

REST API для управления каталогом товаров, предназначенное для будущей админки. API построено на принципах RESTful архитектуры с поддержкой матричной системы атрибутов.

## 🔧 Базовая конфигурация

### Base URL
```
Production: https://your-domain.com/api/v1
Development: http://localhost:8000/api/v1
```

### Аутентификация
```http
Authorization: Bearer {api_token}
Content-Type: application/json
Accept: application/json
```

### Стандартные HTTP коды ответов
- `200` - Успешный запрос
- `201` - Ресурс создан
- `400` - Ошибка валидации
- `401` - Неавторизован
- `403` - Доступ запрещен
- `404` - Ресурс не найден
- `422` - Ошибка валидации данных
- `500` - Внутренняя ошибка сервера

## 📦 Товары (Products)

### Получение списка товаров

```http
GET /api/v1/products
```

**Параметры запроса:**
```json
{
  "category_id": 123,
  "filters": {
    "Производитель": "Festo",
    "Рабочее давление": {
      "min": 10,
      "max": 20
    }
  },
  "sort": "price",
  "sort_direction": "asc",
  "per_page": 20,
  "page": 1
}
```

**Ответ:**
```json
{
  "data": [
    {
      "id": 123456,
      "sku": "192553",
      "sku_org": "192553-FESTO",
      "name": "Фильтр Festo LF-D-MAXI",
      "category_id": 45,
      "manufacturer": {
        "id": 12,
        "name": "Festo"
      },
      "series": {
        "id": 5,
        "name": "LF"
      },
      "price": 15420.50,
      "status": true,
      "quantity": 10,
      "main_image": "https://cdn.example.com/images/192553.jpg",
      "created_at": "2024-01-15T10:30:00Z",
      "updated_at": "2024-01-20T15:45:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 36000,
    "total_pages": 1800
  },
  "filters_applied": {
    "Производитель": "Festo",
    "Рабочее давление": {"min": 10, "max": 20}
  },
  "performance": {
    "query_time_ms": 85,
    "cache_hit": true
  }
}
```

### Получение товара по ID

```http
GET /api/v1/products/{id}
```

**Ответ:**
```json
{
  "data": {
    "id": 123456,
    "sku": "192553",
    "name": "Фильтр Festo LF-D-MAXI",
    "category": {
      "id": 45,
      "name": "Подготовка воздуха",
      "path": "Промышленность/Пневматика/Подготовка воздуха"
    },
    "manufacturer": {
      "id": 12,
      "name": "Festo",
      "country": "Германия"
    },
    "price": 15420.50,
    "quantity": 10,
    "status": true,
    
    "matrix_attributes": {
      "Шапка": {
        "name": "Шапка",
        "is_filterable": false,
        "attributes": [
          {
            "name": "Родина бренда",
            "value": "Германия",
            "is_filterable": false
          },
          {
            "name": "Группа",
            "value": "Фильтры пневматические",
            "is_filterable": false
          }
        ]
      },
      "Основные характеристики": {
        "name": "Основные характеристики",
        "is_filterable": true,
        "attributes": [
          {
            "name": "Производитель",
            "value": "Festo",
            "is_filterable": true
          },
          {
            "name": "Серия",
            "value": "LF",
            "is_filterable": true
          },
          {
            "name": "Рабочая температура",
            "value": "от -10 до 60",
            "unit": "°C",
            "range": {"from": -10, "to": 60},
            "is_filterable": true
          }
        ]
      },
      "Технические характеристики": {
        "name": "Технические характеристики",
        "is_filterable": true,
        "attributes": [
          {
            "name": "Рабочее давление",
            "value": "16",
            "numeric_value": 16,
            "unit": "бар",
            "is_filterable": true
          },
          {
            "name": "Степень фильтрации",
            "value": "40",
            "numeric_value": 40,
            "unit": "мкм",
            "is_filterable": false
          }
        ]
      }
    },
    
    "media": {
      "images": [
        {
          "url": "https://cdn.example.com/products/192553/main.jpg",
          "is_primary": true,
          "alt": "Фильтр Festo LF-D-MAXI - основное изображение"
        },
        {
          "url": "https://cdn.example.com/products/192553/side.jpg", 
          "is_primary": false,
          "alt": "Фильтр Festo LF-D-MAXI - вид сбоку"
        }
      ],
      "documents": [
        {
          "url": "https://cdn.example.com/docs/192553/manual.pdf",
          "type": "manual",
          "name": "Руководство по эксплуатации"
        }
      ]
    },
    
    "relations": {
      "alternatives": [123457, 123458],
      "accessories": [123500, 123501],
      "compatible": [123600]
    },
    
    "created_at": "2024-01-15T10:30:00Z",
    "updated_at": "2024-01-20T15:45:00Z"
  }
}
```

### Создание товара

```http
POST /api/v1/products
```

**Тело запроса:**
```json
{
  "sku": "NEW-SKU-123",
  "sku_org": "VENDOR-SKU-123",
  "name": "Новый товар",
  "category_id": 45,
  "manufacturer_id": 12,
  "series_id": 5,
  "price": 1000.00,
  "quantity": 100,
  "status": true,
  "main_image": "https://cdn.example.com/images/new-product.jpg",
  
  "attributes": {
    "Производитель": {
      "value": "Festo",
      "type": "select"
    },
    "Рабочее давление": {
      "value": "16",
      "type": "number",
      "unit": "бар"
    },
    "Рабочая температура": {
      "value": "от -10 до 60", 
      "type": "range",
      "range": {"from": -10, "to": 60},
      "unit": "°C"
    }
  }
}
```

**Ответ:**
```json
{
  "data": {
    "id": 123457,
    "sku": "NEW-SKU-123",
    // ... полные данные товара
  },
  "message": "Товар успешно создан"
}
```

### Обновление товара

```http
PUT /api/v1/products/{id}
```

**Тело запроса:** такое же как при создании

### Удаление товара

```http
DELETE /api/v1/products/{id}
```

## 📋 Категории (Categories)

### Получение списка категорий

```http
GET /api/v1/categories
```

**Параметры:**
- `parent_id` - ID родительской категории (null для корневых)
- `with_matrix` - включить матрицы атрибутов (true/false)
- `active_only` - только активные категории (true/false)

**Ответ:**
```json
{
  "data": [
    {
      "id": 45,
      "name": "Подготовка воздуха",
      "parent_id": 44,
      "status": true,
      "sort_order": 10,
      "products_count": 36000,
      "children_count": 12,
      "path": "Промышленность/Пневматика/Подготовка воздуха",
      "attribute_matrix": {
        "groups": {
          // ... матрица атрибутов
        }
      }
    }
  ]
}
```

### Получение матрицы атрибутов категории

```http
GET /api/v1/categories/{id}/matrix
```

**Ответ:**
```json
{
  "data": {
    "category_id": 45,
    "category_name": "Подготовка воздуха",
    "matrix": {
      "groups": {
        "Основные характеристики": {
          "sort_order": 1,
          "is_filterable": true,
          "attributes": {
            "Производитель": {
              "type": "select",
              "required": true,
              "filterable": true,
              "searchable": true,
              "options_source": "manufacturers"
            }
          }
        }
      },
      "filter_priority": ["Производитель", "Серия"]
    }
  }
}
```

### Обновление матрицы атрибутов

```http
PUT /api/v1/categories/{id}/matrix
```

**Тело запроса:**
```json
{
  "matrix": {
    "groups": {
      "Основные характеристики": {
        "sort_order": 1,
        "attributes": {
          "Производитель": {
            "type": "select",
            "required": true,
            "filterable": true
          }
        }
      }
    }
  }
}
```

## 🔍 Фильтры

### Получение доступных фильтров для категории

```http
GET /api/v1/categories/{id}/filters
```

**Параметры:**
- `applied_filters` - уже примененные фильтры для пересчета

**Ответ:**
```json
{
  "data": {
    "category_id": 45,
    "total_products": 36000,
    "filters": {
      "Производитель": {
        "attribute_id": 12,
        "type": "select",
        "values": [
          {
            "value": "Festo",
            "products_count": 15000
          },
          {
            "value": "SMC",
            "products_count": 12000
          },
          {
            "value": "Parker",
            "products_count": 9000
          }
        ]
      },
      "Рабочее давление": {
        "attribute_id": 15,
        "type": "range",
        "min_value": 1,
        "max_value": 50,
        "unit": "бар",
        "popular_ranges": [
          {"from": 1, "to": 10, "products_count": 20000},
          {"from": 10, "to": 25, "products_count": 12000},
          {"from": 25, "to": 50, "products_count": 4000}
        ]
      }
    }
  },
  "performance": {
    "cache_hit": true,
    "query_time_ms": 15
  }
}
```

## 🏭 Производители (Manufacturers)

### Получение списка производителей

```http
GET /api/v1/manufacturers
```

**Ответ:**
```json
{
  "data": [
    {
      "id": 12,
      "name": "Festo",
      "country": "Германия",
      "is_active": true,
      "products_count": 50000,
      "series_count": 150
    }
  ]
}
```

### Получение серий производителя

```http
GET /api/v1/manufacturers/{id}/series
```

## 📊 Аналитика и статистика

### Статистика категории

```http
GET /api/v1/categories/{id}/stats
```

**Ответ:**
```json
{
  "data": {
    "category_id": 45,
    "total_products": 36000,
    "active_products": 35500,
    "manufacturers_count": 25,
    "price_range": {
      "min": 150.00,
      "max": 50000.00,
      "avg": 2500.00
    },
    "top_manufacturers": [
      {"name": "Festo", "products_count": 15000},
      {"name": "SMC", "products_count": 12000}
    ],
    "attributes_usage": {
      "Производитель": {"filled": 36000, "percentage": 100},
      "Рабочее давление": {"filled": 34000, "percentage": 94.4}
    }
  }
}
```

### Производительность API

```http
GET /api/v1/system/performance
```

**Ответ:**
```json
{
  "data": {
    "database": {
      "total_products": 2000000,
      "total_categories": 1100,
      "avg_query_time_ms": 85,
      "cache_hit_rate": 92.5
    },
    "cache": {
      "redis_status": "connected",
      "cache_size_mb": 2048,
      "hit_rate_24h": 89.2
    },
    "queues": {
      "pending_jobs": 15,
      "failed_jobs": 2,
      "avg_processing_time_ms": 120
    }
  }
}
```

## 🔄 Массовые операции

### Массовое обновление товаров

```http
POST /api/v1/products/bulk-update
```

**Тело запроса:**
```json
{
  "filters": {
    "category_id": 45,
    "manufacturer": "Festo"
  },
  "updates": {
    "status": false,
    "attributes": {
      "Новый атрибут": {
        "value": "Новое значение",
        "type": "text"
      }
    }
  }
}
```

### Экспорт товаров

```http
POST /api/v1/products/export
```

**Тело запроса:**
```json
{
  "format": "xlsx",
  "filters": {
    "category_id": 45
  },
  "fields": ["sku", "name", "price", "attributes"]
}
```

**Ответ:**
```json
{
  "data": {
    "job_id": "export_job_123",
    "status": "processing",
    "estimated_time_minutes": 15
  }
}
```

### Статус экспорта

```http
GET /api/v1/export-jobs/{job_id}
```

## 🚀 Оптимизация и кэширование

### Принудительное обновление кэша

```http
POST /api/v1/cache/rebuild
```

**Тело запроса:**
```json
{
  "type": "filters",
  "category_ids": [45, 46, 47]
}
```

### Очистка кэша

```http
DELETE /api/v1/cache
```

**Параметры:**
- `type` - тип кэша (filters, products, categories)
- `category_id` - конкретная категория

## ❌ Обработка ошибок

### Стандартный формат ошибки

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Ошибка валидации данных",
    "details": {
      "sku": ["Поле SKU обязательно для заполнения"],
      "price": ["Цена должна быть больше 0"]
    },
    "trace_id": "abc123def456"
  }
}
```

### Коды ошибок

- `VALIDATION_ERROR` - Ошибка валидации
- `RESOURCE_NOT_FOUND` - Ресурс не найден
- `UNAUTHORIZED` - Не авторизован
- `FORBIDDEN` - Доступ запрещен
- `RATE_LIMIT_EXCEEDED` - Превышен лимит запросов
- `INTERNAL_ERROR` - Внутренняя ошибка сервера
- `DATABASE_ERROR` - Ошибка базы данных
- `CACHE_ERROR` - Ошибка кэша

## 🔒 Безопасность

### Rate Limiting
- **Аутентифицированные пользователи**: 1000 запросов/час
- **Неаутентифицированные**: 100 запросов/час
- **Массовые операции**: 10 запросов/час

### CORS настройки
```
Access-Control-Allow-Origin: https://admin.your-domain.com
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Authorization, Content-Type, Accept
```

## 📝 Примеры использования

### JavaScript/Fetch
```javascript
const response = await fetch('/api/v1/products?category_id=45', {
  headers: {
    'Authorization': 'Bearer ' + token,
    'Content-Type': 'application/json'
  }
});

const data = await response.json();
console.log(data.data); // массив товаров
```

### PHP/Laravel
```php
$response = Http::withToken($token)
    ->get('/api/v1/products', [
        'category_id' => 45,
        'filters' => ['Производитель' => 'Festo']
    ]);

$products = $response->json('data');
```

### cURL
```bash
curl -X GET "https://api.example.com/api/v1/products?category_id=45" \
  -H "Authorization: Bearer your_token_here" \
  -H "Content-Type: application/json"
```
