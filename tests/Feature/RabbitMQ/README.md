# RabbitMQ Integration Tests

## QueueIntegrityTest

Интеграционный тест для проверки целостности системы очередей RabbitMQ.

### Что проверяет:

1. **Отсутствие ошибок "incomplete class"** - основная проблема, которая возникает когда Laravel не может найти Job класс
2. **Реальную обработку событий** - создание, обновление, удаление сущностей
3. **Batch обработку** - пакетные операции с множественными данными  
4. **Связи между Send* и Process* Job классами** - корректность архитектуры
5. **Consumer команды** - что они могут запускаться без ошибок
6. **Правильность импортов** - корректные пространства имен в коде

### Зачем нужен:

- Выявляет проблемы интеграции на раннем этапе
- Предотвращает ошибки типа "Job is incomplete class" в продакшене
- Проверяет архитектурную целостность системы очередей
- Ловит опечатки в именах классов и неправильные импорты

### Как запустить:

```bash
# Только этот тест
php artisan test tests/Feature/RabbitMQ/QueueIntegrityTest.php

# Все RabbitMQ тесты
php artisan test tests/Feature/RabbitMQ/

# С подробным выводом
php artisan test tests/Feature/RabbitMQ/QueueIntegrityTest.php --verbose
```

### При добавлении новых Job классов:

1. Добавьте их в тест `test_job_class_dependencies_are_resolvable()`
2. Добавьте соответствующие consumer команды в `test_consumer_commands_can_be_instantiated()`
3. Создайте специфичные тесты для новых сущностей по аналогии с `test_attribute_group_jobs_process_without_incomplete_class_errors()`
