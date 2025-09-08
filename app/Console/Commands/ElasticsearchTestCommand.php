<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ElasticsearchService;
use App\Services\ProductSearchService;
use Illuminate\Console\Command;

class ElasticsearchTestCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:test 
                            {query? : Поисковый запрос для тестирования}
                            {--sku= : Тест поиска по SKU}
                            {--autocomplete= : Тест автодополнения}
                            {--similar= : ID товара для поиска похожих}
                            {--connection : Проверить подключение к Elasticsearch}';

    /**
     * The console command description.
     */
    protected $description = 'Тестирование функций поиска Elasticsearch';

    private ElasticsearchService $elasticsearch;
    private ProductSearchService $searchService;

    public function __construct(ElasticsearchService $elasticsearch, ProductSearchService $searchService)
    {
        parent::__construct();
        $this->elasticsearch = $elasticsearch;
        $this->searchService = $searchService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('connection')) {
            return $this->testConnection();
        }

        if ($sku = $this->option('sku')) {
            return $this->testSkuSearch($sku);
        }

        if ($autocompleteQuery = $this->option('autocomplete')) {
            return $this->testAutocomplete($autocompleteQuery);
        }

        if ($similarProductId = $this->option('similar')) {
            return $this->testSimilarSearch((int) $similarProductId);
        }

        $query = $this->argument('query');
        if ($query) {
            return $this->testSearch($query);
        }

        $this->info('Выберите тип теста:');
        $this->info('  elasticsearch:test "поисковый запрос"');
        $this->info('  elasticsearch:test --sku=ABC123');
        $this->info('  elasticsearch:test --autocomplete="поис"');
        $this->info('  elasticsearch:test --similar=123');
        $this->info('  elasticsearch:test --connection');

        return self::SUCCESS;
    }

    private function testConnection(): int
    {
        $this->info('Тестирование подключения к Elasticsearch...');

        if ($this->elasticsearch->ping()) {
            $this->info('✅ Подключение к Elasticsearch успешно');
            
            // Проверяем существование индекса товаров
            $indexName = $this->elasticsearch->getIndexName('products');
            if ($this->elasticsearch->indexExists($indexName)) {
                $this->info("✅ Индекс {$indexName} существует");
                
                // Получаем статистику
                $stats = $this->elasticsearch->getIndexStats($indexName);
                if (!empty($stats['indices'][$indexName]['total']['docs']['count'])) {
                    $count = $stats['indices'][$indexName]['total']['docs']['count'];
                    $this->info("📊 Количество документов в индексе: " . number_format($count));
                }
            } else {
                $this->warn("⚠️  Индекс {$indexName} не существует");
            }
            
            return self::SUCCESS;
        } else {
            $this->error('❌ Не удается подключиться к Elasticsearch');
            $this->error('Проверьте настройки в .env файле:');
            $this->error('- ELASTICSEARCH_HOST=' . config('elasticsearch.host'));
            $this->error('- ELASTICSEARCH_PORT=' . config('elasticsearch.port'));
            $this->error('- ELASTICSEARCH_SCHEME=' . config('elasticsearch.scheme'));
            return self::FAILURE;
        }
    }

    private function testSearch(string $query): int
    {
        $this->info("Тестирование поиска по запросу: \"{$query}\"");

        try {
            $results = $this->searchService->search($query, [], [], 1, 10);

            $this->info("Найдено товаров: {$results['pagination']['total']}");

            if (!empty($results['data'])) {
                $this->table(
                    ['ID', 'SKU', 'Название', 'Цена', 'Релевантность'],
                    array_map(function ($product) {
                        return [
                            $product['id'],
                            $product['sku'] ?? 'N/A',
                            mb_substr($product['name'] ?? 'N/A', 0, 50),
                            number_format($product['price'] ?? 0, 2) . ' ₽',
                            round($product['_score'] ?? 0, 3)
                        ];
                    }, array_slice($results['data'], 0, 5))
                );

                if (count($results['data']) > 5) {
                    $this->info("... и еще " . (count($results['data']) - 5) . " товаров");
                }
            } else {
                $this->warn('Товары не найдены');
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Ошибка при поиске: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function testSkuSearch(string $sku): int
    {
        $this->info("Тестирование поиска по SKU: \"{$sku}\"");

        try {
            $product = $this->searchService->searchBySku($sku);

            if ($product) {
                $this->info('✅ Товар найден:');
                $this->table(
                    ['Поле', 'Значение'],
                    [
                        ['ID', $product['id']],
                        ['SKU', $product['sku'] ?? 'N/A'],
                        ['Название', $product['name'] ?? 'N/A'],
                        ['Цена', number_format($product['price'] ?? 0, 2) . ' ₽'],
                        ['Активен', $product['is_active'] ? 'Да' : 'Нет'],
                        ['В наличии', $product['quantity'] ?? 0],
                    ]
                );
            } else {
                $this->warn("❌ Товар с SKU \"{$sku}\" не найден");
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Ошибка при поиске по SKU: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function testAutocomplete(string $query): int
    {
        $this->info("Тестирование автодополнения для: \"{$query}\"");

        try {
            $suggestions = $this->searchService->autocomplete($query, 10);

            if (!empty($suggestions)) {
                $this->info("Найдено предложений: " . count($suggestions));
                foreach ($suggestions as $i => $suggestion) {
                    $this->line(($i + 1) . ". {$suggestion}");
                }
            } else {
                $this->warn('Предложения не найдены');
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Ошибка при автодополнении: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function testSimilarSearch(int $productId): int
    {
        $this->info("Тестирование поиска похожих товаров для ID: {$productId}");

        try {
            $similarProducts = $this->searchService->findSimilar($productId, 5);

            if (!empty($similarProducts)) {
                $this->info("Найдено похожих товаров: " . count($similarProducts));
                $this->table(
                    ['ID', 'SKU', 'Название', 'Цена', 'Релевантность'],
                    array_map(function ($product) {
                        return [
                            $product['id'],
                            $product['sku'] ?? 'N/A',
                            mb_substr($product['name'] ?? 'N/A', 0, 50),
                            number_format($product['price'] ?? 0, 2) . ' ₽',
                            round($product['_score'] ?? 0, 3)
                        ];
                    }, $similarProducts)
                );
            } else {
                $this->warn('Похожие товары не найдены');
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Ошибка при поиске похожих товаров: " . $e->getMessage());
            return self::FAILURE;
        }
    }
}

