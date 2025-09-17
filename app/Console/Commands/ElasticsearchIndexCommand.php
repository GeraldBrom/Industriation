<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ElasticsearchService;
use App\Services\ProductIndexer;
use App\Services\CategoryIndexer;
use Illuminate\Console\Command;

class ElasticsearchIndexCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:index
                            {action : Действие (create|recreate|delete|status|stats)}
                            {--index=products : Название индекса (products|categories)}
                            {--force : Принудительное выполнение без подтверждения}';

    /**
     * The console command description.
     */
    protected $description = 'Управление индексами Elasticsearch';

    private ElasticsearchService $elasticsearch;
    private ProductIndexer $productIndexer;
    private CategoryIndexer $categoryIndexer;

    public function __construct(ElasticsearchService $elasticsearch, ProductIndexer $productIndexer, CategoryIndexer $categoryIndexer)
    {
        parent::__construct();
        $this->elasticsearch = $elasticsearch;
        $this->productIndexer = $productIndexer;
        $this->categoryIndexer = $categoryIndexer;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');
        $indexType = $this->option('index');

        if (!$this->elasticsearch->ping()) {
            $this->error('Не удается подключиться к Elasticsearch. Проверьте настройки подключения.');
            return self::FAILURE;
        }

        switch ($action) {
            case 'create':
                return $this->createIndex($indexType);
            case 'recreate':
                return $this->recreateIndex($indexType);
            case 'delete':
                return $this->deleteIndex($indexType);
            case 'status':
                return $this->showStatus($indexType);
            case 'stats':
                return $this->showStats($indexType);
            default:
                $this->error("Неизвестное действие: {$action}");
                $this->info('Доступные действия: create, recreate, delete, status, stats');
                return self::FAILURE;
        }
    }

    private function createIndex(string $indexType): int
    {
        if (!in_array($indexType, ['products', 'categories'])) {
            $this->error("Поддерживаются только индексы 'products' и 'categories'");
            return self::FAILURE;
        }

        if ($indexType === 'products') {
            $this->info('Создание индекса товаров...');

            if ($this->productIndexer->indexExists()) {
                $this->warn('Индекс товаров уже существует');
                return self::SUCCESS;
            }

            if ($this->productIndexer->createIndex()) {
                $this->info('✅ Индекс товаров успешно создан');
                return self::SUCCESS;
            } else {
                $this->error('❌ Ошибка при создании индекса товаров');
                return self::FAILURE;
            }
        } else {
            $this->info('Создание индекса категорий...');

            if ($this->categoryIndexer->indexExists()) {
                $this->warn('Индекс категорий уже существует');
                return self::SUCCESS;
            }

            if ($this->categoryIndexer->createIndex()) {
                $this->info('✅ Индекс категорий успешно создан');
                return self::SUCCESS;
            } else {
                $this->error('❌ Ошибка при создании индекса категорий');
                return self::FAILURE;
            }
        }
    }

    private function recreateIndex(string $indexType): int
    {
        if (!in_array($indexType, ['products', 'categories'])) {
            $this->error("Поддерживаются только индексы 'products' и 'categories'");
            return self::FAILURE;
        }

        if (!$this->option('force')) {
            if (!$this->confirm('Это действие удалит существующий индекс и создаст новый. Продолжить?')) {
                $this->info('Операция отменена');
                return self::SUCCESS;
            }
        }

        if ($indexType === 'products') {
            $this->info('Пересоздание индекса товаров...');

            if ($this->productIndexer->recreateIndex()) {
                $this->info('✅ Индекс товаров успешно пересоздан');
                return self::SUCCESS;
            } else {
                $this->error('❌ Ошибка при пересоздании индекса товаров');
                return self::FAILURE;
            }
        } else {
            $this->info('Пересоздание индекса категорий...');

            if ($this->categoryIndexer->recreateIndex()) {
                $this->info('✅ Индекс категорий успешно пересоздан');
                return self::SUCCESS;
            } else {
                $this->error('❌ Ошибка при пересоздании индекса категорий');
                return self::FAILURE;
            }
        }
    }

    private function deleteIndex(string $indexType): int
    {
        if (!in_array($indexType, ['products', 'categories'])) {
            $this->error("Поддерживаются только индексы 'products' и 'categories'");
            return self::FAILURE;
        }

        if (!$this->option('force')) {
            $indexLabel = $indexType === 'products' ? 'товаров' : 'категорий';
            if (!$this->confirm("Это действие безвозвратно удалит индекс {$indexLabel}. Продолжить?")) {
                $this->info('Операция отменена');
                return self::SUCCESS;
            }
        }

        $indexLabel = $indexType === 'products' ? 'товаров' : 'категорий';
        $this->info("Удаление индекса {$indexLabel}...");

        $indexName = $this->elasticsearch->getIndexName($indexType);

        if ($this->elasticsearch->deleteIndex($indexName)) {
            $this->info("✅ Индекс {$indexLabel} успешно удален");
            return self::SUCCESS;
        } else {
            $this->error("❌ Ошибка при удалении индекса {$indexLabel}");
            return self::FAILURE;
        }
    }

    private function showStatus(string $indexType): int
    {
        if (!in_array($indexType, ['products', 'categories'])) {
            $this->error("Поддерживаются только индексы 'products' и 'categories'");
            return self::FAILURE;
        }

        $indexLabel = $indexType === 'products' ? 'товаров' : 'категорий';
        $this->info("Статус индекса {$indexLabel}:");

        $indexer = $indexType === 'products' ? $this->productIndexer : $this->categoryIndexer;

        if ($indexer->indexExists()) {
            $this->info('✅ Индекс существует');

            $stats = $indexer->getIndexStats();
            if (!empty($stats)) {
                $indexName = $this->elasticsearch->getIndexName($indexType);
                $indexStats = $stats['indices'][$indexName] ?? [];

                if (isset($indexStats['total']['docs']['count'])) {
                    $this->info("📊 Количество документов: " . number_format($indexStats['total']['docs']['count']));
                }

                if (isset($indexStats['total']['store']['size_in_bytes'])) {
                    $sizeInMb = round($indexStats['total']['store']['size_in_bytes'] / 1024 / 1024, 2);
                    $this->info("💾 Размер индекса: {$sizeInMb} MB");
                }
            }
        } else {
            $this->warn('❌ Индекс не существует');
        }

        return self::SUCCESS;
    }

    private function showStats(string $indexType): int
    {
        if (!in_array($indexType, ['products', 'categories'])) {
            $this->error("Поддерживаются только индексы 'products' и 'categories'");
            return self::FAILURE;
        }

        $indexer = $indexType === 'products' ? $this->productIndexer : $this->categoryIndexer;
        $indexLabel = $indexType === 'products' ? 'товаров' : 'категорий';

        if (!$indexer->indexExists()) {
            $this->warn("Индекс {$indexLabel} не существует");
            return self::SUCCESS;
        }

        $this->info("Статистика индекса {$indexLabel}:");

        $stats = $indexer->getIndexStats();

        if (empty($stats)) {
            $this->error('Не удалось получить статистику индекса');
            return self::FAILURE;
        }

        $indexName = $this->elasticsearch->getIndexName($indexType);
        $indexStats = $stats['indices'][$indexName] ?? [];

        if (empty($indexStats)) {
            $this->error('Статистика индекса пуста');
            return self::FAILURE;
        }

        // Общая информация
        $this->table(['Параметр', 'Значение'], [
            ['Название индекса', $indexName],
            ['Количество документов', number_format($indexStats['total']['docs']['count'] ?? 0)],
            ['Удаленные документы', number_format($indexStats['total']['docs']['deleted'] ?? 0)],
            ['Размер (байт)', number_format($indexStats['total']['store']['size_in_bytes'] ?? 0)],
            ['Размер (MB)', round(($indexStats['total']['store']['size_in_bytes'] ?? 0) / 1024 / 1024, 2)],
        ]);

        // Статистика поиска
        if (isset($indexStats['total']['search'])) {
            $searchStats = $indexStats['total']['search'];
            $this->newLine();
            $this->info('📈 Статистика поиска:');
            $this->table(['Параметр', 'Значение'], [
                ['Общее количество запросов', number_format($searchStats['query_total'] ?? 0)],
                ['Время выполнения запросов (мс)', number_format($searchStats['query_time_in_millis'] ?? 0)],
                ['Текущие запросы', number_format($searchStats['query_current'] ?? 0)],
                ['Количество fetch операций', number_format($searchStats['fetch_total'] ?? 0)],
                ['Время fetch операций (мс)', number_format($searchStats['fetch_time_in_millis'] ?? 0)],
            ]);
        }

        // Статистика индексации
        if (isset($indexStats['total']['indexing'])) {
            $indexingStats = $indexStats['total']['indexing'];
            $this->newLine();
            $this->info('📝 Статистика индексации:');
            $this->table(['Параметр', 'Значение'], [
                ['Общее количество индексаций', number_format($indexingStats['index_total'] ?? 0)],
                ['Время индексации (мс)', number_format($indexingStats['index_time_in_millis'] ?? 0)],
                ['Текущие индексации', number_format($indexingStats['index_current'] ?? 0)],
                ['Количество удалений', number_format($indexingStats['delete_total'] ?? 0)],
                ['Время удалений (мс)', number_format($indexingStats['delete_time_in_millis'] ?? 0)],
            ]);
        }

        return self::SUCCESS;
    }
}

