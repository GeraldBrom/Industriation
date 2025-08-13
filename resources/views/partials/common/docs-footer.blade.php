<!-- Footer for API Documentation -->
<footer class="docs-footer">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-section">
                <h4>🔗 Полезные ссылки</h4>
                <ul>
                    <li><a href="https://swagger.io/docs/" target="_blank">Swagger Documentation</a></li>
                    <li><a href="https://editor.swagger.io/" target="_blank">Swagger Editor</a></li>
                    <li><a href="https://openapi.tools/" target="_blank">OpenAPI Tools</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>📚 Документация</h4>
                <ul>
                    <li><a href="/api/openapi.yaml" target="_blank">OpenAPI YAML</a></li>
                    <li><a href="/docs/api" target="_blank">API Docs</a></li>
                    <li><a href="/health" target="_blank">Health Check</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>🛠️ Разработка</h4>
                <ul>
                    <li><a href="https://laravel.com/docs" target="_blank">Laravel Docs</a></li>
                    <li><a href="https://laravel.com/docs/sanctum" target="_blank">Sanctum</a></li>
                    <li><a href="https://github.com/your-repo" target="_blank">GitHub</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>📞 Поддержка</h4>
                <ul>
                    <li>Email: dev@industriation.ru</li>
                    <li>Версия API: 1.0.0</li>
                    <li>Последнее обновление: {{ date('d.m.Y') }}</li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; {{ date('Y') }} Industriation. Все права защищены.</p>
            <p>API построен с использованием Laravel, OpenAPI 3.1 и Swagger UI</p>
        </div>
    </div>
</footer>

<style>
.docs-footer {
    background: #1f2937;
    color: #f9fafb;
    margin-top: 60px;
    border-top: 1px solid #374151;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px 20px;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    margin-bottom: 30px;
}

.footer-section h4 {
    color: #fbbf24;
    margin-bottom: 15px;
    font-size: 1rem;
    font-weight: 600;
}

.footer-section ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-section ul li {
    margin-bottom: 8px;
}

.footer-section ul li a {
    color: #d1d5db;
    text-decoration: none;
    transition: color 0.2s;
    font-size: 0.9rem;
}

.footer-section ul li a:hover {
    color: #fbbf24;
}

.footer-section ul li:not(:has(a)) {
    color: #9ca3af;
    font-size: 0.85rem;
}

.footer-bottom {
    border-top: 1px solid #374151;
    padding-top: 20px;
    text-align: center;
    color: #9ca3af;
    font-size: 0.85rem;
}

.footer-bottom p {
    margin: 5px 0;
}

@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
    }
    
    .footer-section {
        margin-bottom: 20px;
    }
}
</style>
