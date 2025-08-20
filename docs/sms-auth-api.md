# API для авторизации через SMS

## Описание

Система позволяет пользователям авторизоваться по номеру телефона через SMS-код. Реализована с использованием методологии DDD и включает защиту от злоупотреблений.

## Настройка

Добавьте в файл `.env` следующие переменные:

```env
SSMS_SU_API_URL=https://api2.ssms.su
SSMS_SU_EMAIL=ka@industriation.ru
SSMS_SU_PASSWORD=ndSoYdxNxikyvP8P
SSMS_SU_SENDER=Industr
```

## Эндпоинты

### 1. Отправка SMS-кода

**POST** `/api/sms-auth/send-code`

Отправляет 6-значный код на указанный номер телефона.

**Параметры запроса:**
```json
{
  "phone": "+79123456789",
  "session_id": "уникальный_идентификатор_сессии"
}
```

**Ответ при успехе (200):**
```json
{
  "success": true,
  "data": {
    "message": "Код отправлен на номер +7912***6789",
    "verification_id": 123,
    "expires_in": 600
  }
}
```

**Возможные ошибки:**
- `400` - Неверные данные или превышен лимит
- `422` - Ошибка валидации
- `429` - Слишком много запросов

### 2. Проверка SMS-кода и авторизация

**POST** `/api/sms-auth/verify-code`

Проверяет введенный код и авторизует пользователя.

**Параметры запроса:**
```json
{
  "phone": "+79123456789",
  "code": "123456",
  "session_id": "уникальный_идентификатор_сессии"
}
```

**Ответ при успехе (200):**
```json
{
  "success": true,
  "data": {
    "message": "Успешная авторизация",
    "user": {
      "id": 1,
      "name": "Пользователь +7912***6789",
      "email": "user_79123456789@temp.industriation.ru",
      "phone": "+79123456789",
      "role": "customer"
    },
    "token": "1|абвгдеёжзийклмнопрстуфхцчшщъыьэюя..."
  }
}
```

**Возможные ошибки:**
- `400` - Неверный код, сессия или код истек
- `422` - Ошибка валидации
- `429` - Слишком много попыток

### 3. Информация о пользователе

**GET** `/api/sms-auth/me`

Возвращает информацию о текущем авторизованном пользователе.

**Заголовки:**
```
Authorization: Bearer {token}
```

**Ответ при успехе (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Пользователь +7912***6789",
    "email": "user_79123456789@temp.industriation.ru",
    "phone": "+79123456789",
    "role": "customer",
    "phone_verified_at": "2025-08-19T11:30:00.000000Z",
    "created_at": "2025-08-19T11:30:00.000000Z"
  }
}
```

### 4. Выход из системы

**POST** `/api/sms-auth/logout`

Удаляет текущий токен пользователя.

**Заголовки:**
```
Authorization: Bearer {token}
```

**Ответ при успехе (200):**
```json
{
  "success": true,
  "data": {
    "message": "Успешный выход из системы"
  }
}
```

## Ограничения и защита

1. **Rate Limiting для отправки SMS:**
   - Не более 3 попыток с одного IP за 5 минут
   - Не более 5 запросов с одного номера в час
   - Не более 5 запросов с одной сессии в час

2. **Rate Limiting для проверки кода:**
   - Не более 10 попыток с одного IP в минуту
   - Не более 3 попыток для одной верификации

3. **Время жизни кода:**
   - SMS-код действителен в течение 10 минут

4. **Автоматическая очистка:**
   - Истекшие верификации удаляются командой `php artisan sms:cleanup-expired`

## Примеры использования

### JavaScript (fetch)

```javascript
// Отправка SMS-кода
async function sendSmsCode(phone) {
  const sessionId = generateSessionId(); // Ваша функция генерации ID сессии
  
  const response = await fetch('/api/sms-auth/send-code', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
      phone: phone,
      session_id: sessionId
    })
  });
  
  const result = await response.json();
  
  if (result.success) {
    console.log('SMS отправлен:', result.data.message);
    return { sessionId, verificationId: result.data.verification_id };
  } else {
    throw new Error(result.message);
  }
}

// Проверка кода
async function verifyCode(phone, code, sessionId) {
  const response = await fetch('/api/sms-auth/verify-code', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
      phone: phone,
      code: code,
      session_id: sessionId
    })
  });
  
  const result = await response.json();
  
  if (result.success) {
    // Сохраняем токен для дальнейших запросов
    localStorage.setItem('auth_token', result.data.token);
    return result.data.user;
  } else {
    throw new Error(result.message);
  }
}

// Генерация ID сессии (64-символьная hex строка)
function generateSessionId() {
  const bytes = new Uint8Array(32);
  crypto.getRandomValues(bytes);
  return Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
}
```

### PHP (Guzzle)

```php
use GuzzleHttp\Client;

$client = new Client(['base_uri' => 'https://your-domain.com/api/']);

// Отправка SMS-кода
$sessionId = bin2hex(random_bytes(32));

$response = $client->post('sms-auth/send-code', [
    'json' => [
        'phone' => '+79123456789',
        'session_id' => $sessionId
    ]
]);

$result = json_decode($response->getBody(), true);

if ($result['success']) {
    echo "SMS отправлен: " . $result['data']['message'];
    $verificationId = $result['data']['verification_id'];
}

// Проверка кода
$response = $client->post('sms-auth/verify-code', [
    'json' => [
        'phone' => '+79123456789',
        'code' => '123456',
        'session_id' => $sessionId
    ]
]);

$result = json_decode($response->getBody(), true);

if ($result['success']) {
    $token = $result['data']['token'];
    $user = $result['data']['user'];
    
    // Используем токен для авторизованных запросов
    $response = $client->get('sms-auth/me', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);
}
```

## Архитектура

Система построена с использованием методологии DDD:

- **Domain Layer**: Бизнес-логика, сущности, value objects
- **Application Layer**: Сервисы приложения, оркестрация
- **Infrastructure Layer**: Реализация репозиториев, внешние сервисы
- **Presentation Layer**: Контроллеры, валидация запросов

### Основные компоненты

1. **Value Objects:**
   - `PhoneNumber` - нормализация и валидация номеров
   - `SmsCode` - генерация и проверка 6-значных кодов
   - `SessionId` - идентификаторы сессий

2. **Entities:**
   - `SmsVerification` - SMS верификация с состоянием

3. **Services:**
   - `SmsAuthService` - основной сервис авторизации
   - `SsmsSuSmsService` - интеграция с SSMS.SU

4. **Repository:**
   - `SmsVerificationRepositoryInterface` - интерфейс
   - `EloquentSmsVerificationRepository` - реализация для Eloquent

## Обслуживание

### Команды Artisan

```bash
# Очистка истекших верификаций
php artisan sms:cleanup-expired
```

### Настройка cron для автоматической очистки

Добавьте в crontab:

```cron
# Очистка каждые 30 минут
*/30 * * * * cd /path/to/project && php artisan sms:cleanup-expired
```

## Логирование

Все операции логируются с маскированием номеров телефонов для безопасности:
- Отправка SMS
- Ошибки API
- Успешные авторизации
- Превышение лимитов

Логи можно найти в `storage/logs/laravel.log`.
