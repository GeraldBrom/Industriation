@if(app()->environment('local') && config('app.debug'))
<div id="profiler-toggle" style="
    position: fixed;
    top: 10px;
    right: 10px;
    z-index: 999999;
    background: #2d3748;
    border: 1px solid #4a5568;
    border-radius: 8px;
    padding: 8px 12px;
    color: #e2e8f0;
    font-family: 'Courier New', monospace;
    font-size: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    gap: 8px;
">
    <span style="color: #68d391;">🔧</span>
    <span>Профилировщик</span>
    <label style="
        position: relative;
        display: inline-block;
        width: 40px;
        height: 20px;
    ">
        <input type="checkbox" id="profiler-checkbox" style="
            opacity: 0;
            width: 0;
            height: 0;
        " {{ session('profiler_enabled', true) ? 'checked' : '' }}>
        <span style="
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #4a5568;
            transition: .4s;
            border-radius: 20px;
        " id="profiler-slider">
            <span style="
                position: absolute;
                content: '';
                height: 16px;
                width: 16px;
                left: 2px;
                bottom: 2px;
                background-color: white;
                transition: .4s;
                border-radius: 50%;
            " id="profiler-slider-circle"></span>
        </span>
    </label>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkbox = document.getElementById('profiler-checkbox');
    const slider = document.getElementById('profiler-slider');
    const circle = document.getElementById('profiler-slider-circle');
    
    // Обновляем внешний вид в зависимости от состояния
    function updateSlider() {
        if (checkbox.checked) {
            slider.style.backgroundColor = '#68d391';
            circle.style.transform = 'translateX(20px)';
        } else {
            slider.style.backgroundColor = '#4a5568';
            circle.style.transform = 'translateX(0px)';
        }
    }
    
    // Инициализация
    updateSlider();
    
    // Обработчик изменения
    checkbox.addEventListener('change', function() {
        updateSlider();
        
        // Перезагружаем страницу с параметром профилировщика
        const url = new URL(window.location);
        url.searchParams.set('profiler', this.checked ? '1' : '0');
        window.location.href = url.toString();
    });
});
</script>
@endpush

@if(session('profiler_enabled', true))
    <!-- Дополнительная информация для разработки -->
    <div id="profiler-info" style="
        position: fixed;
        bottom: 10px;
        right: 10px;
        z-index: 999998;
        background: rgba(45, 55, 72, 0.95);
        border: 1px solid #4a5568;
        border-radius: 8px;
        padding: 10px;
        color: #e2e8f0;
        font-family: 'Courier New', monospace;
        font-size: 11px;
        max-width: 300px;
        backdrop-filter: blur(10px);
    ">
        <div style="color: #68d391; font-weight: bold; margin-bottom: 8px;">
            📊 Метрики страницы
        </div>
        
        <div style="display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; align-items: center;">
            <span style="color: #a0aec0;">Память:</span>
            <span>{{ round(memory_get_usage()/1024/1024, 2) }} MB</span>
            
            <span style="color: #a0aec0;">Пик памяти:</span>
            <span>{{ round(memory_get_peak_usage()/1024/1024, 2) }} MB</span>
            
            <span style="color: #a0aec0;">Время загрузки:</span>
            <span id="page-load-time">...</span>
            
            @if(request()->has('search'))
                <span style="color: #a0aec0;">Поиск:</span>
                <span style="color: #fbb6ce;">{{ request()->get('search') }}</span>
            @endif
            
            @auth
                <span style="color: #a0aec0;">Пользователь:</span>
                <span>{{ Auth::user()->email }}</span>
            @endauth
        </div>
        
        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #4a5568; font-size: 10px; color: #a0aec0;">
            Laravel {{ app()->version() }} | PHP {{ PHP_VERSION }}
        </div>
    </div>
    
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Отображаем время загрузки страницы
        window.addEventListener('load', function() {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            const loadTimeElement = document.getElementById('page-load-time');
            if (loadTimeElement) {
                loadTimeElement.textContent = Math.round(loadTime) + ' ms';
                
                // Цвет в зависимости от времени загрузки
                if (loadTime > 3000) {
                    loadTimeElement.style.color = '#fc8181'; // red
                } else if (loadTime > 1500) {
                    loadTimeElement.style.color = '#f6e05e'; // yellow
                } else {
                    loadTimeElement.style.color = '#68d391'; // green
                }
            }
        });
    });
    </script>
    @endpush
@endif
@endif
