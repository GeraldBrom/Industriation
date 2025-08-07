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

    @include('partials.docs-nav')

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
                <span style="background: #dc2626; color: white; font-size: 0.65rem; padding: 2px 5px; border-radius: 8px; font-weight: 500;">v1.0.0</span>
            </h2>

            <div style="background: white; border-radius: 5px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1); overflow: hidden;">
                <!-- Version 1.0.0 -->
                <div style="padding: 10px; border-bottom: 1px solid #f3f4f6;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                        <h3 style="margin: 0; color: #1f2937; font-size: 0.9rem; font-weight: 600;">v1.0.0</h3>
                        <span style="background: #059669; color: white; font-size: 0.6rem; padding: 1px 4px; border-radius: 4px; font-weight: 500;">INITIAL RELEASE</span>
                        <span style="color: #6b7280; font-size: 0.7rem;">15.10.2024</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.75rem;">
                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #059669; font-size: 0.75rem; font-weight: 600;">🚀 Основной функционал API</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Категории:</strong> CRUD операции, иерархическая структура</li>
                                <li><strong>Атрибуты:</strong> создание, редактирование, типизация данных</li>
                                <li><strong>Шаблоны:</strong> управление шаблонами товаров с атрибутами</li>
                                <li><strong>Образцы:</strong> создание экземпляров товаров по шаблонам</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #dc2626; font-size: 0.75rem; font-weight: 600;">🔒 Аутентификация и авторизация</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Laravel Sanctum:</strong> токен-основанная аутентификация</li>
                                <li><strong>Роли пользователей:</strong> viewer, editor, admin</li>
                                <li><strong>Разграничение доступа:</strong> контроль прав на уровне операций</li>
                                <li><strong>Безопасность:</strong> middleware для защиты эндпоинтов</li>
                            </ul>
                        </div>

                        <div>
                            <h4 style="margin: 0 0 3px 0; color: #3b82f6; font-size: 0.75rem; font-weight: 600;">📊 API структура</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>RESTful:</strong> стандартные HTTP методы (GET, POST, PUT, DELETE)</li>
                                <li><strong>JSON формат:</strong> все запросы и ответы в JSON</li>
                                <li><strong>Пагинация:</strong> постраничная навигация для списков</li>
                                <li><strong>Фильтрация:</strong> поиск и сортировка данных</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f59e0b; font-size: 0.75rem; font-weight: 600;">📋 Документация и тестирование</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>OpenAPI 3.1:</strong> автоматическая генерация документации</li>
                                <li><strong>Swagger UI:</strong> интерактивное тестирование API</li>
                                <li><strong>Примеры запросов:</strong> детальные схемы для всех эндпоинтов</li>
                                <li><strong>Валидация:</strong> проверка входящих данных</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #8b5cf6; font-size: 0.75rem; font-weight: 600;">🔍 Аудит и логирование</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>История изменений:</strong> полное отслеживание всех операций</li>
                                <li><strong>Версионность:</strong> сохранение истории версий объектов</li>
                                <li><strong>Метаданные:</strong> автор, время создания/изменения</li>
                                <li><strong>Мониторинг:</strong> логирование операций и ошибок</li>
                            </ul>

                            <h4 style="margin: 8px 0 3px 0; color: #f97316; font-size: 0.75rem; font-weight: 600;">⚠️ Статус разработки</h4>
                            <ul style="margin: 0; padding-left: 10px; color: #374151; line-height: 1.2;">
                                <li><strong>Автогенерация:</strong> структура создана Cursor на основе анализа</li>
                                <li><strong>Начальная версия:</strong> требует дальнейшей проработки архитектуры</li>
                                <li><strong>Планирование:</strong> необходимо продумать финальную структуру</li>
                                <li><strong>Итерация:</strong> версия подлежит рефакторингу и оптимизации</li>
                            </ul>

                            <div style="background: #ecfdf5; border: 1px solid #059669; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #065f46; font-size: 0.65rem; font-weight: 500;">
                                    🎯 <strong>Первый релиз:</strong> полнофункциональный API для управления каталогом товаров
                                </p>
                            </div>
                            
                            <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 3px; padding: 4px; margin-top: 4px;">
                                <p style="margin: 0; color: #92400e; font-size: 0.65rem; font-weight: 500;">
                                    🤖 <strong>Auto-generated:</strong> создано Cursor автоматически, требует архитектурной проработки
                                </p>
                            </div>
                        </div>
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

    @include('partials.docs-footer')
</body>

</html>