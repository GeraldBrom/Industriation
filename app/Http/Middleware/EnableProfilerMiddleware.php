<?php

namespace App\Http\Middleware;

use Barryvdh\Debugbar\Facades\Debugbar;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnableProfilerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Включаем профилировщик только в локальной среде и в режиме отладки
        if (app()->environment('local') && config('app.debug')) {
            
            // Проверяем параметр запроса для принудительного включения/отключения
            if ($request->has('profiler')) {
                $enableProfiler = $request->boolean('profiler');
                session(['profiler_enabled' => $enableProfiler]);
            }
            
            // Проверяем настройки сессии
            $profilerEnabled = session('profiler_enabled', true);
            
            if ($profilerEnabled) {
                // Включаем Debugbar
                if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
                    Debugbar::enable();
                    
                    // Добавляем дополнительную информацию
                    $this->addProfilerData($request);
                }
            } else {
                // Отключаем Debugbar
                if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
                    Debugbar::disable();
                }
            }
        }

        $response = $next($request);
        
        // Добавляем пост-обработку данных профилировщика
        if (app()->environment('local') && config('app.debug') && session('profiler_enabled', true)) {
            $this->addResponseData($response);
        }

        return $response;
    }
    
    /**
     * Добавляет дополнительные данные профилирования
     */
    private function addProfilerData(Request $request): void
    {
        if (!class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            return;
        }

        // Добавляем информацию о запросе
        Debugbar::info('Request URL: ' . $request->fullUrl());
        Debugbar::info('Request Method: ' . $request->method());
        Debugbar::info('User Agent: ' . $request->userAgent());
        
        // Добавляем информацию об IP
        Debugbar::info('Client IP: ' . $request->ip());
        
        // Добавляем информацию о пользователе (если авторизован)
        if (Auth::check()) {
            $user = Auth::user();
            Debugbar::info('Authenticated User ID: ' . $user->id);
            Debugbar::info('User Email: ' . $user->email);
        }
        
        // Добавляем информацию о памяти на старте
        Debugbar::info('Memory usage at start: ' . $this->formatBytes(memory_get_usage()));
        Debugbar::info('Peak memory usage: ' . $this->formatBytes(memory_get_peak_usage()));
        
        // Добавляем информацию о времени выполнения PHP
        Debugbar::startMeasure('php_execution', 'PHP Execution Time');
        
        // Добавляем информацию о конфигурации
        Debugbar::addMessage('PHP Version: ' . PHP_VERSION, 'info');
        Debugbar::addMessage('Laravel Version: ' . app()->version(), 'info');
        
        // Добавляем кастомные метрики для поиска
        if ($request->has('search') || str_contains($request->path(), 'search')) {
            Debugbar::startMeasure('search_operation', 'Search Operation');
        }
        
        // Добавляем метрики для каталога
        if (str_contains($request->path(), 'catalog') || str_contains($request->path(), 'products')) {
            Debugbar::startMeasure('catalog_operation', 'Catalog Operation');
        }
    }
    
    /**
     * Добавляет данные после обработки ответа
     */
    private function addResponseData(Response $response): void
    {
        if (!class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            return;
        }

        // Завершаем измерение времени выполнения PHP
        if (Debugbar::hasCollector('time')) {
            Debugbar::stopMeasure('php_execution');
        }
        
        // Добавляем информацию об ответе
        Debugbar::info('Response Status: ' . $response->getStatusCode());
        Debugbar::info('Response Size: ' . strlen($response->getContent()) . ' bytes');
        
        // Добавляем финальную информацию о памяти
        Debugbar::info('Memory usage at end: ' . $this->formatBytes(memory_get_usage()));
        Debugbar::info('Final peak memory: ' . $this->formatBytes(memory_get_peak_usage()));
        
        // Останавливаем специфичные измерения
        if (Debugbar::hasCollector('time')) {
            $collectors = ['search_operation', 'catalog_operation'];
            foreach ($collectors as $collector) {
                if (method_exists(Debugbar::getCollector('time'), 'hasStartedMeasure')) {
                    // Если есть активное измерение, останавливаем его
                    try {
                        Debugbar::stopMeasure($collector);
                    } catch (\Exception $e) {
                        // Игнорируем ошибки остановки измерений
                    }
                }
            }
        }
    }
    
    /**
     * Форматирует байты в читаемый формат
     */
    private function formatBytes(int $size, int $precision = 2): string
    {
        $base = log($size, 1024);
        $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
    }
}
