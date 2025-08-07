<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Industriation Shop API - Документация</title>
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/swagger-ui-dist@5.10.5/swagger-ui.css" />
    <style>
        html {
            box-sizing: border-box;
            overflow: -moz-scrollbars-vertical;
            overflow-y: scroll;
        }

        *,
        *:before,
        *:after {
            box-sizing: inherit;
        }

        body {
            margin: 0;
            background: #fafafa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .swagger-ui .topbar {
            background-color: #1f2937;
            border-bottom: 1px solid #374151;
        }

        .swagger-ui .topbar .download-url-wrapper {
            display: none;
        }

        .swagger-ui .info {
            margin: 50px 0;
        }

        .swagger-ui .info .title {
            color: #1f2937;
            font-size: 36px;
            margin-bottom: 10px;
        }

        .swagger-ui .info .description {
            color: #6b7280;
            font-size: 16px;
            line-height: 1.6;
        }

        .swagger-ui .scheme-container {
            background: #ffffff;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .swagger-ui .opblock.opblock-get {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .swagger-ui .opblock.opblock-post {
            border-color: #3b82f6;
            background: rgba(59, 130, 246, 0.1);
        }

        .swagger-ui .opblock.opblock-put {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.1);
        }

        .swagger-ui .opblock.opblock-patch {
            border-color: #8b5cf6;
            background: rgba(139, 92, 246, 0.1);
        }

        .swagger-ui .opblock.opblock-delete {
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }

        .swagger-ui .opblock .opblock-summary-method {
            font-weight: 700;
            min-width: 80px;
            padding: 6px 15px;
            text-align: center;
            border-radius: 3px;
            text-shadow: 0 1px 0 rgba(0, 0, 0, .1);
        }

        .swagger-ui .btn.authorize {
            background-color: #10b981;
            border-color: #10b981;
        }

        .swagger-ui .btn.authorize:hover {
            background-color: #059669;
            border-color: #059669;
        }

        .custom-header {
            background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
            color: white;
            padding: 20px 0;
            text-align: center;
            margin-bottom: 0;
        }

        .custom-header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .custom-header p {
            margin: 10px 0 0 0;
            opacity: 0.8;
            font-size: 1.1rem;
        }

        .api-info {
            background: white;
            padding: 30px;
            margin: 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .api-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .api-info-item {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #10b981;
        }

        .api-info-item h3 {
            margin: 0 0 10px 0;
            color: #1f2937;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .api-info-item p {
            margin: 0;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .api-info-item code {
            background: #1f2937;
            color: #10b981;
            padding: 4px 8px;
            border-radius: 4px;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 0.85rem;
        }

        .swagger-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .loading {
            text-align: center;
            padding: 50px;
            color: #6b7280;
            font-size: 1.1rem;
        }

        .error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 20px;
            border-radius: 8px;
            margin: 20px;
            text-align: center;
        }

        /* Навигация и футер стили */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        nav {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .nav-links a {
            color: #4a5568;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: #e2e8f0;
            color: #3182ce;
        }

        footer {
            background: #2d3748;
            color: white;
            padding: 2rem 0;
            margin-top: 3rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1rem;
            color: #90cdf4;
        }

        .footer-section ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section ul li a {
            color: #cbd5e0;
            text-decoration: none;
        }

        .footer-section ul li a:hover {
            color: #90cdf4;
        }
    </style>
</head>

<body>
    <!-- Custom Header -->
    <div class="custom-header">
        <h1>Industriation Shop API</h1>
        <p>Интерактивная документация API v1.0.0</p>
    </div>

    <!-- @include('partials.docs-nav') -->

    <!-- API Info Section -->
    <div class="api-info">
        <div class="api-info-grid">
            <div class="api-info-item">
                <h3>🌐 Base URL</h3>
                <p><code id="base-url-display">https://industriation-back.nccn.ru/api</code></p>
            </div>
            <div class="api-info-item">
                <h3>🔒 Аутентификация</h3>
                <p>Laravel Sanctum (Bearer Token)</p>
            </div>
            <div class="api-info-item">
                <h3>📊 Формат данных</h3>
                <p><code>application/json</code></p>
            </div>
            <div class="api-info-item">
                <h3>📋 OpenAPI</h3>
                <p>Спецификация версии <code>3.1.0</code></p>
                <p style="margin-top: 8px;">
                    <a href="#" id="openapi-source-link" target="_blank" style="color: #10b981; text-decoration: none; font-size: 0.85rem;">
                        📄 Исходный YAML файл
                    </a>
                </p>
            </div>
            <div class="api-info-item">
                <h3>🚀 Возможности</h3>
                <p>Управление категориями, атрибутами, шаблонами и образцами</p>
            </div>
            <div class="api-info-item">
                <h3>🔍 Аудит</h3>
                <p>Полное отслеживание изменений и история версий</p>
            </div>
        </div>
    </div>

    <!-- Changelog Section -->
    <div style="background: #f8fafc; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; padding: 15px 0;">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
            <h2 style="color: #1f2937; margin: 0 0 10px 0; font-size: 1.2rem; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                📋 Changelog
                <span style="background: #dc2626; color: white; font-size: 0.65rem; padding: 2px 5px; border-radius: 8px; font-weight: 500;">v1.24.0</span>
            </h2>

            <div style="background: white; border-radius: 5px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1); overflow: hidden;">

                <!-- Version 1.24.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.24.0</h3>
                        <span style="background: #059669; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">NEW ENDPOINT</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="margin-bottom: 8px;">
                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🚀 Новые возможности</h4>
                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                            <li><strong>Новый эндпоинт:</strong> <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">GET /product-attributes/matrices/{templateId}/full</code></li>
                            <li><strong>Полная матрица:</strong> возвращает данные товаров из matrix_rows</li>
                            <li><strong>Оптимизация:</strong> старые эндпоинты больше не возвращают поле 'data' товаров</li>
                        </ul>
                    </div>

                    <div style="margin-bottom: 8px;">
                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">🔧 API изменения</h4>
                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                            <li><strong>MatrixResource:</strong> поле 'data' теперь всегда пустой массив []</li>
                            <li><strong>MatrixWithDataResource:</strong> новый ресурс для полной матрицы</li>
                            <li><strong>MatrixService:</strong> метод getFullMatrixByTemplateId()</li>
                            <li><strong>Обратная совместимость:</strong> старые эндпоинты работают как прежде</li>
                        </ul>
                    </div>

                    <div>
                        <h4 style="margin: 0 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">⚠️ Breaking Changes</h4>
                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                            <li><strong>Поле 'data':</strong> убрано из MatrixResource для оптимизации</li>
                            <li><strong>OpenAPI:</strong> схема Matrix обновлена, добавлена MatrixWithData</li>
                            <li><strong>Рекомендация:</strong> используйте /full эндпоинт для получения товаров</li>
                        </ul>
                    </div>
                </div>

                <!-- Version 1.23.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.23.0</h3>
                        <span style="background: #dc2626; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">CACHE CLEAR</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🗑️ Новый эндпоинт для очистки кэша</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>POST /sync/cache/clear:</strong> очистка кэша через artisan команды</li>
                                <li><strong>Artisan команды:</strong> cache:clear, config:clear, route:clear, view:clear</li>
                                <li><strong>Гибкие параметры:</strong> можно указать конкретные типы кэша для очистки</li>
                                <li><strong>Обработка ошибок:</strong> команды выполняются последовательно с отчетом об ошибках</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">⚙️ Параметры запроса</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>types:</strong> массив типов кэша [cache, config, route, view]</li>
                                <li><strong>По умолчанию:</strong> выполняются все команды очистки</li>
                                <li><strong>Валидация:</strong> проверка допустимых значений типов</li>
                                <li><strong>Гибкость:</strong> можно очистить только нужные типы кэша</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">📊 Структура ответа</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>HTTP 200:</strong> успешная очистка всех команд</li>
                                <li><strong>HTTP 207:</strong> частичная очистка с ошибками</li>
                                <li><strong>cleared_types:</strong> типы кэша, которые должны были быть очищены</li>
                                <li><strong>commands_executed:</strong> список успешно выполненных команд</li>
                                <li><strong>errors:</strong> список ошибок (если возникли)</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">🔒 Безопасность и логирование</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Роль editor:</strong> требуется для выполнения операции</li>
                                <li><strong>Детальное логирование:</strong> пользователь, команды, ошибки</li>
                                <li><strong>Индивидуальная обработка:</strong> каждая команда выполняется отдельно</li>
                                <li><strong>Устойчивость:</strong> ошибка одной команды не останавливает остальные</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">📋 Примеры использования</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Полная очистка:</strong> {"types": ["cache", "config", "route", "view"]}</li>
                                <li><strong>Только кэш:</strong> {"types": ["cache"]}</li>
                                <li><strong>Конфигурация + маршруты:</strong> {"types": ["config", "route"]}</li>
                                <li><strong>Пустой запрос:</strong> {} (очистка всего)</li>
                            </ul>

                            <div style="background: #fef2f2; border: 1px solid #dc2626; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #991b1b; font-size: 0.65rem; font-weight: 500;">
                                    🗑️ <strong>Администрирование:</strong> мощный инструмент для управления кэшем системы
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.22.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.22.0</h3>
                        <span style="background: #dc2626; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">OPTIMIZED SYNC</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🚀 Оптимизированная синхронизация больших датасетов</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Streaming обработка:</strong> batch size 500 вместо 100 для матриц 2.5ГБ</li>
                                <li><strong>Мониторинг прогресса:</strong> реальное время, ETA, использование памяти</li>
                                <li><strong>Автоматическая защита:</strong> инкрементальная синхронизация для датасетов >10K</li>
                                <li><strong>Контроль ресурсов:</strong> лимиты памяти, таймауты, пауза между батчами</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔧 Новые API endpoints</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>POST /sync-optimized/matrices:</strong> оптимизированная синхронизация</li>
                                <li><strong>GET /sync-optimized/progress:</strong> мониторинг прогресса</li>
                                <li><strong>GET /sync-optimized/stats:</strong> расширенная статистика</li>
                                <li><strong>POST /sync-optimized/stop:</strong> остановка синхронизации</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">💾 Индексы базы данных</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Таблица matrices:</strong> updated_at, template_id, is_valid</li>
                                <li><strong>Таблица templates:</strong> updated_at, category_id, type</li>
                                <li><strong>Составные индексы:</strong> template_id+is_valid, category_id+type</li>
                                <li><strong>Связанные таблицы:</strong> оптимизация categories, attributes, attribute_groups</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">⚡ Производительность</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Скорость обработки:</strong> 200-300 записей/сек</li>
                                <li><strong>Использование памяти:</strong> контролируемое 256-512MB</li>
                                <li><strong>Время выполнения:</strong> 1-2 часа полная, 5-15 мин инкрементальная</li>
                                <li><strong>Автоматическая очистка:</strong> gc_collect_cycles() между батчами</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🛡️ Безопасность и контроль</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Лимиты ошибок:</strong> остановка при превышении 50 ошибок</li>
                                <li><strong>Success rate:</strong> требуется >95% для продолжения</li>
                                <li><strong>Максимальное время:</strong> 1 час для матриц, 10 минут для шаблонов</li>
                                <li><strong>Запрет полной синхронизации:</strong> для датасетов >100K без syncFrom</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #10b981; font-size: 0.75rem; font-weight: 600;">📊 Расширенная статистика</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Детальная отчетность:</strong> батчи, время обработки, пиковая память</li>
                                <li><strong>Рекомендации:</strong> автоматические советы по оптимизации</li>
                                <li><strong>Прогресс-бар:</strong> процент, ETA, записи/сек</li>
                                <li><strong>Адаптивный batch size:</strong> на основе доступной памяти</li>
                            </ul>

                            <div style="background: #fef2f2; border: 1px solid #dc2626; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #991b1b; font-size: 0.65rem; font-weight: 500;">
                                    🚀 <strong>Критически важно:</strong> для датасетов 2.5ГБ+ обязательно использовать оптимизированную синхронизацию
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.21.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.21.0</h3>
                        <span style="background: #dc2626; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">INCREMENTAL SYNC</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🚀 Инкрементальная синхронизация</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Параметр syncFrom:</strong> фильтрация по дате обновления в формате Y-m-d H:i:s</li>
                                <li><strong>Оптимизация трафика:</strong> синхронизация только измененных данных</li>
                                <li><strong>Автоматическое отслеживание:</strong> поле last_sync_at в таблицах templates и matrices</li>
                                <li><strong>Детальная статистика:</strong> reduction_percent и количество отфильтрованных записей</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">📊 База данных</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Новые поля:</strong> last_sync_at (nullable timestamp) в templates и matrices</li>
                                <li><strong>Индексы:</strong> составные индексы для быстрой фильтрации по updated_at</li>
                                <li><strong>Модели:</strong> обновлены Eloquent модели и Domain entities</li>
                                <li><strong>Репозитории:</strong> поддержка сохранения и загрузки last_sync_at</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">⚡ API изменения</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Валидация:</strong> syncFrom принимает формат Y-m-d H:i:s</li>
                                <li><strong>Обратная совместимость:</strong> работа без syncFrom как полная синхронизация</li>
                                <li><strong>Комбинирование фильтров:</strong> syncFrom работает с categoryId, onlyValid и др.</li>
                                <li><strong>Dry-run поддержка:</strong> тестирование без обновления last_sync_at</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">📈 Статистика ответа</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>incremental_sync:</strong> before_filter, after_filter, filtered_out</li>
                                <li><strong>reduction_percent:</strong> процент сокращения объема данных</li>
                                <li><strong>Логирование:</strong> эффективность инкрементальной синхронизации</li>
                                <li><strong>Обновление last_sync_at:</strong> только при успешной синхронизации</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🧪 Тестирование</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Unit тесты:</strong> фильтрация по timestamp и обновление last_sync_at</li>
                                <li><strong>Integration тесты:</strong> API с параметром syncFrom</li>
                                <li><strong>Тест совместимости:</strong> работа без syncFrom параметра</li>
                                <li><strong>Валидация:</strong> тесты форматов даты и комбинаций фильтров</li>
                            </ul>

                            <div style="background: #fef2f2; border: 1px solid #dc2626; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #991b1b; font-size: 0.65rem; font-weight: 500;">
                                    🚀 <strong>Производительность:</strong> сокращение объема данных на 80-90%
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.20.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.20.0</h3>
                        <span style="background: #059669; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">SYNC API</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔄 Новая группа эндпоинтов Sync</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>POST /sync/matrices:</strong> синхронизация матриц через RabbitMQ</li>
                                <li><strong>POST /sync/templates:</strong> синхронизация шаблонов через RabbitMQ</li>
                                <li><strong>GET /sync/status:</strong> статус системы синхронизации и RabbitMQ</li>
                                <li><strong>RabbitMQ интеграция:</strong> отправка событий matrix.created и template.created/updated</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">⚙️ Фильтры и опции</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Фильтры матриц:</strong> categoryId, onlyValid, withoutErrors</li>
                                <li><strong>Фильтры шаблонов:</strong> categoryId, type, withMatricesOnly, eventType</li>
                                <li><strong>Dry-run режим:</strong> тестирование без отправки событий</li>
                                <li><strong>Статистика:</strong> детальная информация о процессе синхронизации</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">📊 Ответы API</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Количество обработанных:</strong> total, synced, skipped записей</li>
                                <li><strong>Примененные фильтры:</strong> полная информация о настройках</li>
                                <li><strong>Время обработки:</strong> processing_time_ms</li>
                                <li><strong>RabbitMQ статистика:</strong> количество отправленных событий</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🔍 Мониторинг</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Статус RabbitMQ:</strong> проверка соединения и очередей</li>
                                <li><strong>Системная статистика:</strong> количество матриц и шаблонов</li>
                                <li><strong>История синхронизации:</strong> информация о последних операциях</li>
                                <li><strong>Проверка ошибок:</strong> валидность матриц и наличие ошибок</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🛡️ Безопасность</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Роль editor:</strong> требуется для запуска синхронизации</li>
                                <li><strong>Валидация параметров:</strong> проверка всех входных данных</li>
                                <li><strong>Обработка ошибок:</strong> корректные HTTP статусы и сообщения</li>
                                <li><strong>Аудит операций:</strong> логирование действий пользователей</li>
                            </ul>

                            <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                    🔄 <strong>RabbitMQ интеграция:</strong> полная синхронизация данных через очереди
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.19.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.19.0</h3>
                        <span style="background: #3b82f6; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">PRIORITY</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔢 Поле priority для атрибутов</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Новое поле:</strong> priority типа integer для упорядочивания атрибутов</li>
                                <li><strong>Значение по умолчанию:</strong> 0 для всех атрибутов</li>
                                <li><strong>Сортировка:</strong> возможность приоритезации атрибутов по важности</li>
                                <li><strong>Валидация:</strong> integer|min:0 с соответствующими сообщениями на русском</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🏗️ База данных и модели</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Миграция:</strong> добавлено поле priority в таблицу attributes после annotations</li>
                                <li><strong>Eloquent модель:</strong> добавлено в fillable и casts массивы Attribute</li>
                                <li><strong>Domain Entity:</strong> добавлен параметр priority и геттер getPriority()</li>
                                <li><strong>Repository:</strong> обновлен mapToDomainModel() с null coalescing оператором</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">📡 API обновления</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Создание атрибутов:</strong> поддержка priority в POST запросах</li>
                                <li><strong>Обновление атрибутов:</strong> поддержка в PUT и PATCH запросах</li>
                                <li><strong>AttributeResource:</strong> поле включено в API ответы</li>
                                <li><strong>Валидация запросов:</strong> обновлены AttributeRequest и AttributePatchRequest</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🔧 Сервисный слой</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>AttributeService:</strong> обновлены методы createAttribute() и updateAttribute()</li>
                                <li><strong>Controller:</strong> поддержка priority в AttributeController</li>
                                <li><strong>Консольные команды:</strong> обновлены для поддержки нового поля</li>
                                <li><strong>Безопасность:</strong> обработка null значений через ?? 0</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">📋 Документация и тесты</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>OpenAPI v1.19.0:</strong> обновлены схемы Attribute и AttributeInput</li>
                                <li><strong>Исправления тестов:</strong> все тесты проходят после обновления маппинга</li>
                                <li><strong>Обновление данных:</strong> null значения priority заменены на 0</li>
                                <li><strong>Обратная совместимость:</strong> сохранена для всех существующих API</li>
                            </ul>

                            <div style="background: #dbeafe; border: 1px solid #3b82f6; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #1e40af; font-size: 0.65rem; font-weight: 500;">
                                    🔢 <strong>Приоритезация:</strong> настройка порядка отображения атрибутов
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.18.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.18.0</h3>
                        <span style="background: #8b5cf6; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">LLM MODEL</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🤖 Поле model для категорий</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Новое поле:</strong> model типа string для хранения названия LLM модели</li>
                                <li><strong>Назначение:</strong> указание модели ИИ для генерации описания товаров в категории</li>
                                <li><strong>Опциональность:</strong> поле nullable, может быть null или строка до 255 символов</li>
                                <li><strong>API интеграция:</strong> поле включено во все ответы с категориями</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔧 База данных и модели</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Миграция:</strong> добавлено поле model в таблицу categories после has_matrix</li>
                                <li><strong>Eloquent модель:</strong> добавлено в fillable массив Category</li>
                                <li><strong>Domain Entity:</strong> добавлен параметр model и геттер getModel()</li>
                                <li><strong>Repository:</strong> обновлен mapToDomainModel() для передачи поля</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">📡 API обновления</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Создание категорий:</strong> поддержка model в POST запросах</li>
                                <li><strong>Обновление категорий:</strong> поддержка в PATCH запросах</li>
                                <li><strong>Валидация:</strong> nullable|string|max:255 с соответствующими сообщениями</li>
                                <li><strong>CategoryResource:</strong> поле включено в API ответы</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">🏗️ Архитектурные изменения</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Service слой:</strong> обновлены методы createCategory() и updateCategory()</li>
                                <li><strong>Controller:</strong> поддержка model в CategoryController</li>
                                <li><strong>Исправления:</strong> обновлены все места создания Category entity</li>
                                <li><strong>Консистентность:</strong> полная интеграция во все слои архитектуры</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">📋 Обновления документации</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>OpenAPI v1.18.0:</strong> обновлены схемы Category и CategoryInput</li>
                                <li><strong>Описание поля:</strong> "Название LLM модели для генерации описания товаров"</li>
                                <li><strong>Nullable поля:</strong> корректно описано как необязательное</li>
                                <li><strong>Валидация:</strong> документированы правила валидации</li>
                            </ul>

                            <div style="background: #f3e8ff; border: 1px solid #8b5cf6; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #6b21a8; font-size: 0.65rem; font-weight: 500;">
                                    🤖 <strong>ИИ интеграция:</strong> подготовка к автогенерации описаний товаров
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.17.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.17.0</h3>
                        <span style="background: #ef4444; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">ERROR TRACKING</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #ef4444; font-size: 0.75rem; font-weight: 600;">🚨 Новое поле matrixHasErrors</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Отслеживание ошибок:</strong> поле matrixHasErrors показывает наличие ошибок в матрицах категории</li>
                                <li><strong>Автоматическое обновление:</strong> становится true при создании/обновлении матрицы с ошибками</li>
                                <li><strong>Умная очистка:</strong> становится false при исправлении всех ошибок или удалении проблемных матриц</li>
                                <li><strong>API интеграция:</strong> поле включено во все ответы с категориями</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔧 База данных и модели</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Миграция:</strong> добавлено поле matrix_has_errors в таблицу categories</li>
                                <li><strong>Eloquent модель:</strong> обновлены fillable и casts в Category</li>
                                <li><strong>Domain Entity:</strong> добавлен параметр matrixHasErrors и геттер matrixHasErrors()</li>
                                <li><strong>Repository:</strong> новый метод updateMatrixHasErrorsByTemplateId()</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">⚡ Консольная команда</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Команда:</strong> <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">categories:update-matrix-errors</code></li>
                                <li><strong>Dry-run режим:</strong> --dry-run для тестирования без изменений</li>
                                <li><strong>Фильтр по категории:</strong> --category-id=123 для обработки одной категории</li>
                                <li><strong>Прогресс-бар:</strong> отображение прогресса обработки</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">🔄 Автоматическая логика</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>При создании матрицы:</strong> matrixHasErrors = !is_valid для категорий шаблона</li>
                                <li><strong>При обновлении матрицы:</strong> пересчет статуса ошибок</li>
                                <li><strong>При удалении матрицы:</strong> проверка оставшихся матриц на ошибки</li>
                                <li><strong>Связь many-to-many:</strong> учитывает все категории через category_template</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">📋 Обновления документации</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Схема Category:</strong> добавлено поле matrixHasErrors в OpenAPI</li>
                                <li><strong>Схема CategoryInput:</strong> поддержка ручного задания значения</li>
                                <li><strong>Описание:</strong> подробное описание автоматической логики</li>
                                <li><strong>Консольные команды:</strong> документация по новой команде</li>
                            </ul>

                            <div style="background: #fef2f2; border: 1px solid #ef4444; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #991b1b; font-size: 0.65rem; font-weight: 500;">
                                    🚨 <strong>Отслеживание ошибок:</strong> автоматический мониторинг качества матриц
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Version 1.16.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.16.0</h3>
                        <span style="background: #10b981; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">MATRICES</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #10b981; font-size: 0.75rem; font-weight: 600;">✅ Изменение поведения GET /matrices/{templateId}</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Новое поведение:</strong> возвращает код 200 с null вместо 404 когда матрица не найдена</li>
                                <li><strong>Консистентность API:</strong> унификация с другими GET endpoints возвращающими null</li>
                                <li><strong>Удобство клиентов:</strong> не нужно обрабатывать 404 как исключение</li>
                                <li><strong>Логичность:</strong> отсутствие данных не является ошибкой</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔧 Техническая реализация</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Контроллер:</strong> MatrixController::show() изменен с errorResponse на successResponse</li>
                                <li><strong>Ответ при отсутствии:</strong> return $this->successResponse(null)</li>
                                <li><strong>Ответ при наличии:</strong> return $this->successResponse(new MatrixResource($matrix))</li>
                                <li><strong>Обратная совместимость:</strong> структура успешного ответа не изменилась</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">📚 Обновления документации</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>OpenAPI схема:</strong> удален ответ 404, обновлен ответ 200</li>
                                <li><strong>Описание метода:</strong> добавлено "или null если матрица не найдена"</li>
                                <li><strong>Схема ответа:</strong> oneOf с Matrix или null</li>
                                <li><strong>Версия API:</strong> обновлена до v1.16.0</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">💡 Преимущества изменения</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Упрощение клиентского кода:</strong> не нужно catch 404 исключений</li>
                                <li><strong>Единообразие:</strong> как в GET /categories/{id}/templates</li>
                                <li><strong>REST best practices:</strong> 404 для несуществующих ресурсов, 200+null для пустых данных</li>
                                <li><strong>Удобство разработки:</strong> простая проверка if (data === null)</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🔄 Миграция кода</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Старый код:</strong> try/catch для 404 ошибок</li>
                                <li><strong>Новый код:</strong> простая проверка response.data === null</li>
                                <li><strong>Совместимость:</strong> успешные ответы остались без изменений</li>
                                <li><strong>Рекомендация:</strong> обновить клиентский код для использования новой логики</li>
                            </ul>

                            <div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #0c4a6e; font-size: 0.65rem; font-weight: 500;">
                                    ✅ <strong>Breaking change:</strong> обновите клиентский код для обработки null вместо 404
                                </p>
                            </div>
                        </div>
                    </div>
                </div>






                <!-- Collapsed previous versions -->
                <div style="padding: 6px 10px; background: #f9fafb;">
                    <details style="cursor: pointer;">
                        <summary style="color: #6b7280; font-size: 0.75rem; font-weight: 500; outline: none;">
                            📚 Предыдущие версии (v1.15.0 и ранее)
                        </summary>
                        <div style="margin-top: 4px; padding-top: 4px; border-top: 1px solid #e5e7eb;">



                            <!-- Version 1.15.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.15.0</h3>
                                    <span style="background: #8b5cf6; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">CATEGORIES</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">📊 Новое поле hasMatrix</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Автоматическое отслеживание:</strong> поле hasMatrix показывает наличие матриц у шаблонов категории</li>
                                            <li><strong>Умное обновление:</strong> автоматически становится true при создании матрицы для шаблона</li>
                                            <li><strong>Автоочистка:</strong> становится false при удалении последней матрицы шаблона</li>
                                            <li><strong>API интеграция:</strong> поле включено во все ответы с категориями</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">🔄 Архитектурные изменения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>База данных:</strong> добавлено поле has_matrix в таблицу categories</li>
                                            <li><strong>Модели:</strong> обновлена Eloquent модель и Domain Entity Category</li>
                                            <li><strong>Репозиторий:</strong> новый метод updateHasMatrixByTemplateId()</li>
                                            <li><strong>Сервисы:</strong> интеграция CategoryService с MatrixService</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">⚡ Автоматическая логика</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>При создании матрицы:</strong> hasMatrix = true для всех категорий шаблона</li>
                                            <li><strong>При удалении матрицы:</strong> проверка других матриц шаблона</li>
                                            <li><strong>Связь many-to-many:</strong> учитывает все категории через category_template</li>
                                            <li><strong>Производительность:</strong> массовое обновление через whereIn</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">📱 Использование в UI</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Индикаторы:</strong> визуальное отображение наличия матриц в категориях</li>
                                            <li><strong>Фильтрация:</strong> возможность фильтровать категории с матрицами</li>
                                            <li><strong>Навигация:</strong> быстрый переход к категориям с данными</li>
                                            <li><strong>Аналитика:</strong> статистика покрытия категорий матрицами</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">📋 Обновления документации</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Схема Category:</strong> добавлено поле hasMatrix в OpenAPI</li>
                                            <li><strong>Схема CategoryInput:</strong> поддержка ручного задания значения</li>
                                            <li><strong>Описания:</strong> подробное описание автоматической логики</li>
                                            <li><strong>Версия API:</strong> обновлена до v1.15.0</li>
                                        </ul>

                                        <div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #0c4a6e; font-size: 0.65rem; font-weight: 500;">
                                                🔗 <strong>Умная связь:</strong> автоматическое отслеживание состояния матриц
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <!-- Version 1.6.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.6.0</h3>
                                    <span style="background: #8b5cf6; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">PATCH OPERATIONS</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🔧 PATCH операции</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Частичные обновления:</strong> только переданные поля изменяются</li>
                                            <li><strong>4 новых маршрута:</strong> PATCH attributes, attribute-groups, templates, samples</li>
                                            <li><strong>Валидация "sometimes":</strong> опциональные поля с правилами</li>
                                            <li><strong>Сохранение текущих значений:</strong> непереданные поля остаются неизменными</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🛡️ Безопасность</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Контроль доступа:</strong> требуется роль 'editor'</li>
                                            <li><strong>Валидация данных:</strong> все поля проверяются</li>
                                            <li><strong>404 ошибки:</strong> корректная обработка несуществующих ресурсов</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🧪 Тестирование</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>11 новых тестов:</strong> полное покрытие PATCH операций</li>
                                            <li><strong>58 assertions:</strong> проверка функциональности и безопасности</li>
                                            <li><strong>Контроль доступа:</strong> тесты ролевых ограничений</li>
                                            <li><strong>Обработка ошибок:</strong> тестирование 404 и валидации</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">📋 Request классы</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">AttributePatchRequest</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">AttributeGroupPatchRequest</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">TemplatePatchRequest</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">SamplePatchRequest</code></li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>REST совместимость</strong> полная поддержка семантики PATCH
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.5.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.5.0</h3>
                                    <span style="background: #3b82f6; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">OPENAPI UPDATE</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">📝 OpenAPI спецификация</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>PATCH схемы:</strong> добавлены для всех ресурсов</li>
                                            <li><strong>Опциональные поля:</strong> все поля без required</li>
                                            <li><strong>Примеры запросов:</strong> документированы PATCH операции</li>
                                            <li><strong>Обновленная версия:</strong> с 1.4.0 до 1.5.0</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔧 Новые схемы</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">AttributePatch</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">AttributeGroupPatch</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">TemplatePatch</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">SamplePatch</code></li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Автодокументация</strong> Swagger UI
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.4.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.4.0</h3>
                                    <span style="background: #7c3aed; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">ATTRIBUTE VALUES</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">🚀 Импорт значений атрибутов</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Столбцы "Значение атрибута":</strong> автоматическое извлечение значений</li>
                                            <li><strong>Множественные столбцы:</strong> поддержка нескольких столбцов значений</li>
                                            <li><strong>Шаблоны с данными:</strong> создание шаблонов с готовыми значениями</li>
                                            <li><strong>Структура values:</strong> заполнение поля values в атрибутах</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔧 Технические улучшения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">prepareExcelAttributeValues()</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">createTemplateFromExcelImport()</code></li>
                                            <li><strong>Автоопределение столбцов:</strong> поиск "Значение атрибута" в строке 2</li>
                                            <li><strong>Расширенные тесты:</strong> проверка импорта значений</li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Обратная совместимость</strong> сохранена
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.3.1 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.3.1</h3>
                                    <span style="background: #059669; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">IMPORT FIX</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🐛 Исправление импорта атрибутов</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Пропуск заголовков:</strong> строки "Название атрибута" автоматически игнорируются</li>
                                            <li><strong>Названия из файла:</strong> группы и атрибуты создаются с именами из Excel</li>
                                            <li><strong>Корректная логика:</strong> группы создаются даже при пропуске заголовков</li>
                                            <li><strong>Проверка дубликатов:</strong> предотвращение создания повторяющихся атрибутов</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">📋 Улучшения импорта</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Многоязычность:</strong> поддержка "Название атрибута", "Attribute name"</li>
                                            <li><strong>Кодировка UTF-8:</strong> корректная обработка русских символов</li>
                                            <li><strong>Расширенные тесты:</strong> проверка пропуска заголовков</li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Обратная совместимость</strong> сохранена
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.3.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.3.0</h3>
                                    <span style="background: #7c3aed; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">ENHANCED TEMPLATES</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">🚀 Расширенные шаблоны</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Полная структура:</strong> группы атрибутов + метаданные</li>
                                            <li><strong>Значения из семплов:</strong> до 50 уникальных значений на атрибут</li>
                                            <li><strong>Богатая информация:</strong> count, aiScore, annotations</li>
                                            <li><strong>Группировка атрибутов</strong> по логическим блокам</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">💡 Преимущества</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Один запрос:</strong> вся информация об атрибутах</li>
                                            <li><strong>Актуальные данные:</strong> из реальных семплов</li>
                                            <li><strong>Удобство фронтенда:</strong> готовая структура для UI</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🔧 Технические изменения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">createEnhancedTemplate()</code> методы</li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">buildEnhancedTemplateStructure()</code></li>
                                            <li><code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">extractAttributeValuesFromSamples()</code></li>
                                            <li>Новые OpenAPI схемы <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">TemplateGroup</code>, <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">TemplateAttribute</code></li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">📋 Новая структура Template</h4>
                                        <div style="background: #f3f4f6; padding: 4px; border-radius: 3px; font-size: 0.65rem; font-family: monospace; color: #374151;">
                                            values: [{ id, name, attributes: [{ id, name, count, custom, aiScore, annotations, <span style="color: #dc2626; font-weight: 600;">values: []</span> }] }]
                                        </div>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Обратная совместимость</strong> сохранена
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.2.0 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.2.0</h3>
                                    <span style="background: #059669; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">IMPORT FIX</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y') }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🐛 Исправление импорта</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Пропуск первой строки:</strong> Excel файлы теперь импортируются корректно</li>
                                            <li><strong>Устранение артефактов:</strong> больше не создаются группы из ID таблиц</li>
                                            <li><strong>Совместимость:</strong> поддержка стандартных Excel файлов с заголовками</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">📋 Формат файлов</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Строка 1:</strong> ID/заголовки (пропускается)</li>
                                            <li><strong>Строка 2+:</strong> данные атрибутов</li>
                                            <li><strong>Колонка A:</strong> названия групп</li>
                                            <li><strong>Колонка B:</strong> названия атрибутов</li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Обратная совместимость</strong> сохранена
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.1.9 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.1.9</h3>
                                    <span style="background: #dbeafe; color: #1e40af; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">TEMPLATE API</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y', strtotime('-1 day')) }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">📋 Templates API изменения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Одиночный шаблон:</strong> GET /categories/{id}/templates теперь возвращает один элемент</li>
                                            <li><strong>Перезатирание:</strong> импорт обновляет существующий шаблон</li>
                                            <li><strong>Поле action:</strong> указывает created/updated в ответе</li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔧 Технические изменения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li>Обновлена <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">getByCategory()</code> логика</li>
                                            <li>Улучшена логика импорта шаблонов</li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">⚠️ Breaking Changes</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>GET /categories/{id}/templates:</strong> возвращает объект/null вместо массива</li>
                                            <li><strong>Импорт шаблонов:</strong> перезаписывает существующие</li>
                                        </ul>

                                        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #dc2626; font-size: 0.65rem; font-weight: 500;">
                                                ⚠️ <strong>Требуется обновление клиентского кода</strong>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.1.8 -->
                            <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.1.8</h3>
                                    <span style="background: #dbeafe; color: #1e40af; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">IMPORT+TEMPLATE</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y', strtotime('-1 day')) }}</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔍 Улучшения поиска</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Регистронезависимый:</strong> FESTO = festo</li>
                                            <li><strong>Fuzzy поиск:</strong> "festo" → "fsto"</li>
                                            <li><strong>Расширенные алгоритмы</strong> поиска</li>
                                            <li><strong>Поиск по производителю</strong></li>
                                        </ul>

                                        <h4 style="margin: 8px 0 3px 0; color: #7c3aed; font-size: 0.75rem; font-weight: 600;">📋 Импорт + Template</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li><strong>Автосоздание:</strong> template после импорта</li>
                                            <li><strong>До 10 атрибутов</strong> в template</li>
                                            <li><strong>Пользовательские названия</strong></li>
                                        </ul>
                                    </div>

                                    <div>
                                        <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🔧 Технические изменения</h4>
                                        <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                            <li>Обновлен <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">searchByNameOrSku()</code></li>
                                            <li>Улучшен удаленный поиск</li>
                                            <li>Расширен <code style="background: #f3f4f6; padding: 1px 2px; border-radius: 2px; font-size: 0.65rem;">templates/import</code></li>
                                            <li>Новые тесты и OpenAPI</li>
                                        </ul>

                                        <div style="background: #ecfdf5; border: 1px solid #10b981; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                            <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                                ✅ <strong>Обратная совместимость</strong> сохранена
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Version 1.1.7 -->
                            <div style="padding: 8px 10px; border-bottom: 1px solid #f3f4f6;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                                    <h3 style="margin: 0; color: #1f2937; font-size: 0.85rem; font-weight: 600;">v1.1.7</h3>
                                    <span style="background: #fef3c7; color: #92400e; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">BREAKING</span>
                                    <span style="color: #6b7280; font-size: 0.7rem;">{{ date('d.m.Y', strtotime('-2 days')) }}</span>
                                </div>

                                <div style="font-size: 0.7rem; color: #374151; line-height: 1.2;">
                                    <strong>Изменения:</strong> Экспорт шаблонов теперь требует categoryId в пути • Улучшенная валидация • Информативные имена файлов
                                </div>
                            </div>

                            <div style="color: #6b7280; font-size: 0.7rem; line-height: 1.2; padding: 10px; background: white;">
                                <strong>v1.21.0:</strong> Инкрементальная синхронизация - параметр syncFrom для оптимизации трафика
                                <br><strong>v1.20.0:</strong> Новая группа эндпоинтов Sync - синхронизация матриц и шаблонов через RabbitMQ
                                <br><strong>v1.19.0:</strong> Поле priority для атрибутов - приоритезация и упорядочивание
                                <br><strong>v1.18.0:</strong> Поле model для категорий - LLM модели для генерации описаний
                                <br><strong>v1.17.0:</strong> Поле matrixHasErrors для категорий - отслеживание ошибок в матрицах
                                <br><strong>v1.16.0:</strong> Изменение поведения GET /matrices/{templateId} - возврат null вместо 404
                                <br><strong>v1.15.0:</strong> Поле hasMatrix для категорий - автоматическое отслеживание наличия матриц
                                <br><strong>v1.14.0:</strong> DELETE endpoints для матриц - удаление по templateId и ID матрицы
                                <br><strong>v1.13.0:</strong> Оптимизация POST ответов - компактные ответы без поля data
                                <br><strong>v1.12.0:</strong> Новая сущность Matrices - Excel импорт и JSON хранение данных
                                <br><strong>v1.11.0:</strong> Поле isBranch для категорий - флаг филиала/отделения
                                <br><strong>v1.10.0:</strong> Перемещение атрибутов между группами и категориями
                                <br><strong>v1.9.0:</strong> Many-to-Many связи шаблонов с категориями
                                <br><strong>v1.8.0:</strong> Типизация шаблонов - поля type и typeValue
                                <br><strong>v1.7.0:</strong> Рефакторинг OpenAPI - корректные пути endpoints
                                <br><strong>v1.6.0:</strong> PATCH операции для частичного обновления ресурсов
                                <br><strong>v1.5.0:</strong> Обновление OpenAPI спецификации для PATCH схем
                                <br><strong>v1.4.0:</strong> Импорт значений атрибутов из Excel столбцов
                                <br><strong>v1.3.1:</strong> Исправление импорта атрибутов - пропуск заголовков
                                <br><strong>v1.3.0:</strong> Расширенные шаблоны с группами атрибутов и значениями
                                <br><strong>v1.2.0:</strong> Исправление импорта - пропуск первой строки Excel
                                <br><strong>v1.1.9:</strong> Templates API изменения - одиночный шаблон вместо массива
                                <br><strong>v1.1.8:</strong> Улучшения поиска + автосоздание шаблонов после импорта
                                <br><strong>v1.1.7:</strong> Экспорт шаблонов требует categoryId в пути
                                <br><strong>v1.1.6:</strong> Базовая функциональность экспорта шаблонов, опциональный categoryId
                                <br><strong>v1.1.5:</strong> Система аудита изменений
                                <br><strong>v1.1.4:</strong> Управление образцами товаров
                                <br><strong>v1.1.3:</strong> Работа с шаблонами атрибутов
                                <br><strong>v1.1.2:</strong> Оптимизация производительности
                                <br><strong>v1.1.1:</strong> Исправления ошибок
                                <br><strong>v1.1.0:</strong> Первая стабильная версия API
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading indicator -->
    <div id="loading" class="loading">
        <div>Загрузка интерактивной документации API...</div>
        <div style="margin-top: 10px; font-size: 0.9rem; opacity: 0.7;">
            Парсинг OpenAPI спецификации ShopOpenAPI.yaml
        </div>
    </div>

    <!-- Error container -->
    <div id="error" class="error" style="display: none;">
        <h3>Ошибка загрузки документации</h3>
        <p>Не удалось загрузить OpenAPI спецификацию. Проверьте доступность файла.</p>
    </div>

    <!-- Swagger UI container -->
    <div class="swagger-container">
        <div id="swagger-ui"></div>
    </div>

    <script src="https://unpkg.com/swagger-ui-dist@5.10.5/swagger-ui-bundle.js"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5.10.5/swagger-ui-standalone-preset.js"></script>
    @php
    $openapiFileTime = filemtime(resource_path('swagger/ShopOpenAPI.yaml'));
    @endphp
    <script>
        // Cache busting на основе времени изменения файла
        const OPENAPI_FILE_VERSION = <?php echo $openapiFileTime; ?>;

        window.onload = function() {
            // Hide loading indicator
            document.getElementById('loading').style.display = 'none';

            console.log('Инициализация Swagger UI...');

            try {
                // Определяем базовый путь с учетом index.php
                const currentPath = window.location.pathname;
                const hasIndexPhp = currentPath.includes('index.php');
                const basePath = hasIndexPhp ? '/index.php' : '';
                const baseUrl = window.location.origin + basePath;

                console.log('Текущий путь:', currentPath);
                console.log('Использует index.php:', hasIndexPhp);
                console.log('Базовый URL:', baseUrl);

                // Используем время изменения файла для cache busting
                const fileVersion = OPENAPI_FILE_VERSION;

                // Обновляем отображение Base URL в интерфейсе
                const baseUrlDisplay = document.getElementById('base-url-display');
                if (baseUrlDisplay) {
                    baseUrlDisplay.textContent = baseUrl + '/api';
                }

                // Обновляем ссылку на исходный OpenAPI файл с cache busting
                const openApiSourceLink = document.getElementById('openapi-source-link');
                if (openApiSourceLink) {
                    openApiSourceLink.href = baseUrl + '/api/openapi.yaml?v=' + fileVersion;
                }

                // Try multiple URLs for OpenAPI spec (YAML format) with file-based cache busting
                const possibleUrls = [
                    baseUrl + '/api/openapi.yaml?v=' + fileVersion,
                    baseUrl + '/resources/swagger/ShopOpenAPI.yaml?v=' + fileVersion,
                    // Fallback URLs без index.php
                    '/api/openapi.yaml?v=' + fileVersion,
                    '/resources/swagger/ShopOpenAPI.yaml?v=' + fileVersion,
                    // Fallback URLs с index.php
                    '/index.php/api/openapi.yaml?v=' + fileVersion,
                    '/index.php/resources/swagger/ShopOpenAPI.yaml?v=' + fileVersion
                ];

                let specUrl = possibleUrls[0]; // Default to first URL

                console.log('Попытка загрузки OpenAPI спецификации из:', specUrl);
                console.log('Доступные URL:', possibleUrls);

                // Initialize Swagger UI
                const ui = SwaggerUIBundle({
                    url: specUrl,
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    presets: [
                        SwaggerUIBundle.presets.apis,
                        SwaggerUIStandalonePreset
                    ],
                    plugins: [
                        SwaggerUIBundle.plugins.DownloadUrl
                    ],
                    layout: "StandaloneLayout",
                    defaultModelsExpandDepth: 1,
                    defaultModelExpandDepth: 1,
                    docExpansion: "list",
                    filter: true,
                    showExtensions: true,
                    showCommonExtensions: true,
                    tryItOutEnabled: true,
                    operationsSorter: "alpha",
                    tagsSorter: "alpha",
                    supportedSubmitMethods: ['get', 'post', 'put', 'delete', 'patch'],
                    validatorUrl: null,
                    requestInterceptor: function(request) {
                        // Add authorization header if token exists
                        const token = localStorage.getItem('api_token');
                        if (token) {
                            request.headers['Authorization'] = 'Bearer ' + token;
                        }
                        return request;
                    },
                    onComplete: function() {
                        console.log('Swagger UI загружен успешно');

                        // Add custom styling and fix filter functionality
                        setTimeout(function() {
                            // Hide the top bar URL input
                            const topbar = document.querySelector('.swagger-ui .topbar');
                            if (topbar) {
                                topbar.style.display = 'none';
                            }

                            // Add custom info section
                            const infoSection = document.querySelector('.swagger-ui .info');
                            if (infoSection) {
                                infoSection.style.display = 'none';
                            }

                            // Improve filter input styling and functionality
                            const filterInput = document.querySelector('.swagger-ui .filter-container input');
                            if (filterInput) {
                                filterInput.placeholder = 'Поиск по операциям и тегам...';
                                filterInput.style.width = '300px';
                                filterInput.style.fontSize = '14px';
                                filterInput.style.padding = '8px 12px';
                                filterInput.style.border = '1px solid #d1d5db';
                                filterInput.style.borderRadius = '6px';
                                filterInput.style.backgroundColor = '#ffffff';

                                // Add event listener to improve search functionality
                                filterInput.addEventListener('input', function(e) {
                                    const searchValue = e.target.value.toLowerCase();
                                    console.log('Поиск по:', searchValue);

                                    // Custom filter logic for better tag search
                                    const operations = document.querySelectorAll('.swagger-ui .opblock');
                                    operations.forEach(function(operation) {
                                        const operationElement = operation;
                                        const operationText = operationElement.textContent.toLowerCase();
                                        const isVisible = operationText.includes(searchValue) || searchValue === '';

                                        operationElement.style.display = isVisible ? 'block' : 'none';
                                    });

                                    // Also filter tags
                                    const tags = document.querySelectorAll('.swagger-ui .opblock-tag-section');
                                    tags.forEach(function(tag) {
                                        const tagText = tag.textContent.toLowerCase();
                                        const hasVisibleOperations = tag.querySelectorAll('.opblock[style*="block"], .opblock:not([style*="none"])').length > 0;
                                        const isTagMatching = tagText.includes(searchValue) || searchValue === '';

                                        tag.style.display = (isTagMatching || hasVisibleOperations) ? 'block' : 'none';
                                    });
                                });
                            }

                            // Add custom CSS for better filter appearance
                            const style = document.createElement('style');
                            style.textContent = `
                                .swagger-ui .filter-container {
                                    padding: 20px !important;
                                    background: #f8f9fa !important;
                                    border-bottom: 1px solid #e5e7eb !important;
                                    margin-bottom: 20px !important;
                                }
                                .swagger-ui .filter-container .filter-wrapper {
                                    display: flex !important;
                                    align-items: center !important;
                                    gap: 10px !important;
                                }
                                .swagger-ui .filter-container label {
                                    font-weight: 600 !important;
                                    color: #374151 !important;
                                    margin-right: 10px !important;
                                }
                                .swagger-ui .opblock-tag {
                                    border-bottom: 1px solid #e5e7eb !important;
                                    margin-bottom: 15px !important;
                                }
                                .swagger-ui .opblock-tag h3 {
                                    font-size: 18px !important;
                                    color: #1f2937 !important;
                                    padding: 10px 0 !important;
                                }
                            `;
                            document.head.appendChild(style);
                        }, 100);
                    },
                    onFailure: function(error) {
                        console.error('Ошибка загрузки Swagger UI:', error);

                        // Try next URL if available
                        const currentIndex = possibleUrls.indexOf(specUrl);
                        if (currentIndex < possibleUrls.length - 1) {
                            console.log('Пробуем следующий URL:', possibleUrls[currentIndex + 1]);
                            specUrl = possibleUrls[currentIndex + 1];

                            // Retry with next URL
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        } else {
                            document.getElementById('error').style.display = 'block';
                            document.getElementById('error').innerHTML = `
                                <h3>Ошибка загрузки документации</h3>
                                <p>Не удалось загрузить OpenAPI спецификацию ни из одного источника:</p>
                                <ul style="text-align: left; margin: 10px 0;">
                                    ${possibleUrls.map(url => `<li><code>${url}</code></li>`).join('')}
                                </ul>
                                <p>Проверьте доступность файла или обратитесь к администратору.</p>
                            `;
                        }
                    }
                });

                // Add token management
                window.setApiToken = function(token) {
                    localStorage.setItem('api_token', token);
                    console.log('API токен сохранен');
                };

                window.clearApiToken = function() {
                    localStorage.removeItem('api_token');
                    console.log('API токен удален');
                };

                // Show token management info
                console.log('Для тестирования API используйте:');
                console.log('setApiToken("your-token-here") - установить токен');
                console.log('clearApiToken() - удалить токен');

            } catch (error) {
                console.error('Критическая ошибка инициализации:', error);
                document.getElementById('loading').style.display = 'none';
                document.getElementById('error').style.display = 'block';
            }
        };
    </script>

    <!-- @include('partials.docs-footer') -->
</body>

</html>