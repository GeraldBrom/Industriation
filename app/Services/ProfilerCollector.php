<?php

namespace App\Services;

use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\Renderable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProfilerCollector extends DataCollector implements Renderable
{
    protected array $queries = [];
    protected array $cacheOperations = [];
    protected array $customMetrics = [];
    protected float $startTime;
    
    public function __construct()
    {
        $this->startTime = microtime(true);
    }
    
    /**
     * Called by the DebugBar when data needs to be collected
     */
    public function collect(): array
    {
        return [
            'queries' => $this->queries,
            'cache_operations' => $this->cacheOperations,
            'custom_metrics' => $this->customMetrics,
            'execution_time' => $this->getExecutionTime(),
            'memory_usage' => $this->getMemoryUsage(),
            'elasticsearch_queries' => $this->getElasticsearchQueries(),
            'redis_operations' => $this->getRedisOperations(),
        ];
    }
    
    /**
     * Returns the unique name of the collector
     */
    public function getName(): string
    {
        return 'industriation_profiler';
    }
    
    /**
     * Returns a hash where keys are control names and their values
     * an array of options as defined in {@see DebugBar\JavascriptRenderer::addControl()}
     */
    public function getWidgets(): array
    {
        return [
            'industriation' => [
                'icon' => 'gear',
                'widget' => 'PhpDebugBar.Widgets.VariableListWidget',
                'map' => 'industriation_profiler',
                'default' => '{}'
            ]
        ];
    }
    
    /**
     * Добавляет информацию о поисковом запросе
     */
    public function addSearchQuery(string $query, float $executionTime, int $resultsCount): void
    {
        $this->customMetrics['searches'][] = [
            'query' => $query,
            'execution_time' => round($executionTime, 4),
            'results_count' => $resultsCount,
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * Добавляет информацию о работе с каталогом
     */
    public function addCatalogOperation(string $operation, array $params, float $executionTime): void
    {
        $this->customMetrics['catalog'][] = [
            'operation' => $operation,
            'params' => $params,
            'execution_time' => round($executionTime, 4),
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * Добавляет информацию о кэш-операции
     */
    public function addCacheOperation(string $operation, string $key, $value = null, float $executionTime = 0): void
    {
        $this->cacheOperations[] = [
            'operation' => $operation,
            'key' => $key,
            'value' => is_string($value) ? substr($value, 0, 100) : gettype($value),
            'execution_time' => round($executionTime, 4),
            'timestamp' => microtime(true)
        ];
    }
    
    /**
     * Добавляет кастомную метрику
     */
    public function addCustomMetric(string $name, $value, string $category = 'general'): void
    {
        $this->customMetrics[$category][$name] = $value;
    }
    
    /**
     * Получает время выполнения
     */
    protected function getExecutionTime(): float
    {
        return round((microtime(true) - $this->startTime) * 1000, 2); // в миллисекундах
    }
    
    /**
     * Получает информацию об использовании памяти
     */
    protected function getMemoryUsage(): array
    {
        return [
            'current' => $this->formatMemorySize(memory_get_usage()),
            'peak' => $this->formatMemorySize(memory_get_peak_usage()),
            'limit' => ini_get('memory_limit')
        ];
    }
    
    /**
     * Получает информацию о запросах к Elasticsearch
     */
    protected function getElasticsearchQueries(): array
    {
        // Здесь можно добавить логику для сбора запросов к Elasticsearch
        return $this->customMetrics['elasticsearch'] ?? [];
    }
    
    /**
     * Получает информацию об операциях с Redis
     */
    protected function getRedisOperations(): array
    {
        return $this->cacheOperations;
    }
    
    /**
     * Форматирует байты в читаемый формат
     */
    protected function formatMemorySize(int $size, int $precision = 2): string
    {
        $base = log($size, 1024);
        $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
    }
}
