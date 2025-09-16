<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductSearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SearchCacheClearCommand extends Command
{
    protected $signature = 'search:cache:clear
                            {--query= : Очистить кэш для конкретного запроса}
                            {--all : Очистить весь кэш поиска}';

    protected $description = 'Очистить кэш результатов поиска';

    private ProductSearchService $productSearch;

    public function __construct(ProductSearchService $productSearch)
    {
        parent::__construct();
        $this->productSearch = $productSearch;
    }

    public function handle(): int
    {
        if ($this->option('all')) {
            return $this->clearAllCache();
        }

        $query = $this->option('query');
        if ($query) {
            return $this->clearQueryCache($query);
        }

        // Интерактивный режим
        return $this->interactiveMode();
    }

    private function clearAllCache(): int
    {
        $this->info('🧹 Очистка всего кэша поиска...');

        try {
            // Очищаем кэш поиска
            $this->productSearch->clearSearchCache();

            // Очищаем кэш изображений товаров
            $patterns = [
                'search_*',
                'product_images_*',
                'popular_*'
            ];

            foreach ($patterns as $pattern) {
                Cache::flush(); // Для простоты очищаем весь кэш
            }

            $this->info('✅ Кэш поиска успешно очищен');
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Ошибка при очистке кэша: ' . $e->getMessage());
            return 1;
        }
    }

    private function clearQueryCache(string $query): int
    {
        $this->info("🧹 Очистка кэша для запроса: \"{$query}\"...");

        try {
            $this->productSearch->clearSearchCache($query);
            $this->info('✅ Кэш для запроса успешно очищен');
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Ошибка при очистке кэша для запроса: ' . $e->getMessage());
            return 1;
        }
    }

    private function interactiveMode(): int
    {
        $this->info('🔍 Управление кэшем поиска');

        $choices = [
            'all' => 'Очистить весь кэш поиска',
            'query' => 'Очистить кэш для конкретного запроса',
            'stats' => 'Показать статистику кэша',
            'exit' => 'Выход'
        ];

        $choice = $this->choice('Выберите действие:', $choices);

        switch ($choice) {
            case 'all':
                return $this->clearAllCache();

            case 'query':
                $query = $this->ask('Введите поисковый запрос:');
                if (!$query) {
                    $this->error('❌ Запрос не может быть пустым');
                    return 1;
                }
                return $this->clearQueryCache($query);

            case 'stats':
                return $this->showCacheStats();

            case 'exit':
            default:
                $this->info('👋 До свидания!');
                return 0;
        }
    }

    private function showCacheStats(): int
    {
        $this->info('📊 Статистика кэша поиска:');

        try {
            $stats = $this->productSearch->getCacheStats();

            $this->table(
                ['Параметр', 'Значение'],
                [
                    ['Драйвер кэша', $stats['cache_driver'] ?? 'Неизвестно'],
                    ['TTL результатов поиска', ($stats['search_cache_ttl'] ?? 0) . ' сек'],
                    ['TTL страниц', ($stats['page_cache_ttl'] ?? 0) . ' сек'],
                    ['TTL изображений', ($stats['images_cache_ttl'] ?? 0) . ' сек'],
                ]
            );

            // Проверяем доступность кэша
            $testKey = 'search_cache_test_' . time();
            Cache::put($testKey, 'test', 10);
            $testResult = Cache::get($testKey);
            Cache::forget($testKey);

            if ($testResult === 'test') {
                $this->info('✅ Кэш работает нормально');
            } else {
                $this->warn('⚠️  Возможны проблемы с кэшем');
            }

            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Ошибка при получении статистики: ' . $e->getMessage());
            return 1;
        }
    }
}