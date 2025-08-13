<!-- Navigation for API Documentation -->
<nav class="docs-navigation">
    <div class="nav-container">
        <div class="nav-links">
            <a href="#overview" class="nav-link">📋 Обзор</a>
            <a href="#authentication" class="nav-link">🔒 Аутентификация</a>
            <a href="#endpoints" class="nav-link">🚀 Endpoints</a>
            <a href="#schemas" class="nav-link">📊 Схемы данных</a>
            <a href="#examples" class="nav-link">💡 Примеры</a>
        </div>
        <div class="nav-actions">
            <button onclick="window.open('/api/openapi.yaml', '_blank')" class="nav-btn">
                📄 YAML
            </button>
            <button onclick="window.open('https://editor.swagger.io/', '_blank')" class="nav-btn">
                ✏️ Editor
            </button>
        </div>
    </div>
</nav>

<style>
.docs-navigation {
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
    padding: 15px 0;
    margin-bottom: 20px;
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.nav-links {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.nav-link {
    color: #374151;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 12px;
    border-radius: 6px;
    transition: all 0.2s;
    font-size: 0.9rem;
}

.nav-link:hover {
    background: #e5e7eb;
    color: #1f2937;
}

.nav-actions {
    display: flex;
    gap: 10px;
}

.nav-btn {
    background: #10b981;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 500;
    transition: background 0.2s;
}

.nav-btn:hover {
    background: #059669;
}

@media (max-width: 768px) {
    .nav-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .nav-links {
        justify-content: center;
    }
    
    .nav-actions {
        justify-content: center;
    }
}
</style>
