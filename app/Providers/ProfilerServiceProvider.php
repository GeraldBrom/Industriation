<?php

namespace App\Providers;

use App\Services\ProfilerCollector;
use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ProfilerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Регистрируем ProfilerCollector как синглтон
        $this->app->singleton(ProfilerCollector::class, function ($app) {
            return new ProfilerCollector();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if (!$this->app->environment('local') || !config('app.debug')) {
            return;
        }

        // Добавляем наш коллектор в Debugbar
        if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            Debugbar::addCollector($this->app->make(ProfilerCollector::class));
        }

        // Слушаем события для профилирования
        $this->registerEventListeners();
        
        // Регистрируем макросы для Laravel Query Builder
        $this->registerQueryMacros();
    }

    /**
     * Регистрирует слушателей событий для профилирования
     */
    protected function registerEventListeners(): void
    {
        $profiler = $this->app->make(ProfilerCollector::class);

        // Слушаем события базы данных
        DB::listen(function ($query) use ($profiler) {
            if (str_contains($query->sql, 'search') || str_contains($query->sql, 'products')) {
                $profiler->addCustomMetric(
                    'database_query',
                    [
                        'sql' => $query->sql,
                        'bindings' => $query->bindings,
                        'time' => $query->time
                    ],
                    'database'
                );
            }
        });

        // Слушаем события кеша
        Event::listen('cache:*', function ($event, $data) use ($profiler) {
            if (is_array($data) && count($data) > 0) {
                $key = $data[0] ?? 'unknown';
                $operation = str_replace('cache:', '', $event);
                $profiler->addCacheOperation($operation, $key);
            }
        });
    }

    /**
     * Регистрирует макросы для Query Builder
     */
    protected function registerQueryMacros(): void
    {
        // Макрос для профилирования поисковых запросов
        \Illuminate\Database\Query\Builder::macro('profileSearch', function ($searchTerm) {
            $profiler = app(ProfilerCollector::class);
            $startTime = microtime(true);
            
            $result = $this;
            
            $executionTime = (microtime(true) - $startTime) * 1000;
            $profiler->addSearchQuery($searchTerm, $executionTime, 0);
            
            return $result;
        });

        // Макрос для профилирования операций каталога
        \Illuminate\Database\Eloquent\Builder::macro('profileCatalog', function ($operation, $params = []) {
            $profiler = app(ProfilerCollector::class);
            $startTime = microtime(true);
            
            $result = $this;
            
            $executionTime = (microtime(true) - $startTime) * 1000;
            $profiler->addCatalogOperation($operation, $params, $executionTime);
            
            return $result;
        });
    }
}
