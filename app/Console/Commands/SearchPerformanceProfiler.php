<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductSearchService;
use App\Services\ElasticsearchService;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SearchPerformanceProfiler extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'search:profile
                            {--queries= : Список запросов для тестирования через запятую}
                            {--iterations=10 : Количество итераций для каждого запроса}
                            {--warmup=3 : Количество разогревающих запросов}
                            {--with-db : Также профилировать запросы к БД}
                            {--clear-cache : Очистить кэш перед тестированием}
                            {--detailed : Детальный вывод результатов}';

    /**
     * The console command description.
     */
    protected $description = 'Профилирование производительности поиска товаров';

    private ProductSearchService $searchService;
    private ElasticsearchService $elasticsearchService;

    public function __construct(
        ProductSearchService $searchService,
        ElasticsearchService $elasticsearchService
    ) {
        parent::__construct();
        $this->searchService = $searchService;
        $this->elasticsearchService = $elasticsearchService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Профилирование производительности поиска');
        $this->newLine();

        // Проверяем подключение к ES
        if (!$this->elasticsearchService->ping()) {
            $this->error('❌ Не удается подключиться к Elasticsearch');
            return self::FAILURE;
        }

        $queries = $this->getTestQueries();
        $iterations = (int) $this->option('iterations');
        $warmupRuns = (int) $this->option('warmup');
        $withDb = $this->option('with-db');
        $clearCache = $this->option('clear-cache');
        $detailed = $this->option('detailed');

        if ($clearCache) {
            $this->info('🧹 Очищаем кэш...');
            Cache::flush();
        }

        $this->info("📊 Параметры тестирования:");
        $this->line("   • Запросов: " . count($queries));
        $this->line("   • Итераций на запрос: {$iterations}");
        $this->line("   • Разогревающих запросов: {$warmupRuns}");
        $this->line("   • Профилирование БД: " . ($withDb ? 'Да' : 'Нет'));
        $this->newLine();

        $results = [];

        foreach ($queries as $query) {
            $this->info("🔍 Тестирую запрос: '{$query}'");

            $queryResult = $this->profileQuery($query, $iterations, $warmupRuns, $withDb, $detailed);
            $results[$query] = $queryResult;

            if ($detailed) {
                $this->displayDetailedResults($query, $queryResult);
            }
            $this->newLine();
        }

        $this->displaySummary($results);
        $this->generateRecommendations($results);

        return self::SUCCESS;
    }

    private function getTestQueries(): array
    {
        $queriesOption = $this->option('queries');

        if ($queriesOption) {
            return array_map('trim', explode(',', $queriesOption));
        }

        // Стандартный набор тестовых запросов
        return [
            'подшипник',
            'электродвигатель',
            'насос',
            'valve',
            'siemens',
            'SKF 6205',
            'очень длинный поисковый запрос с множеством слов для тестирования',
            'несуществующий товар xyz123',
            '123456', // поиск по номеру
            'а', // короткий запрос
        ];
    }

    private function profileQuery(string $query, int $iterations, int $warmupRuns, bool $withDb, bool $detailed): array
    {
        $results = [
            'query' => $query,
            'iterations' => $iterations,
            'es_times' => [],
            'db_times' => [],
            'memory_usage' => [],
            'total_results' => 0,
            'errors' => 0,
        ];

        // Разогрев
        for ($i = 0; $i < $warmupRuns; $i++) {
            try {
                $this->searchService->search($query, [], [], 1, 20);
            } catch (\Exception $e) {
                // Игнорируем ошибки разогрева
            }
        }

        $progressBar = $this->output->createProgressBar($iterations);
        $progressBar->start();

        for ($i = 0; $i < $iterations; $i++) {
            $memoryBefore = memory_get_usage(true);

            try {
                // Профилирование ES запроса
                $esStart = microtime(true);

                if ($withDb) {
                    // Включаем логирование запросов к БД
                    DB::enableQueryLog();
                }

                $searchResults = $this->searchService->search($query, [], [], 1, 20);

                $esEnd = microtime(true);
                $esTime = ($esEnd - $esStart) * 1000; // в миллисекундах

                $results['es_times'][] = $esTime;
                $results['total_results'] = $searchResults['total'] ?? 0;

                if ($withDb) {
                    $dbQueries = DB::getQueryLog();
                    $dbTime = array_sum(array_column($dbQueries, 'time'));
                    $results['db_times'][] = $dbTime;
                    DB::disableQueryLog();
                }

                $memoryAfter = memory_get_usage(true);
                $results['memory_usage'][] = ($memoryAfter - $memoryBefore) / 1024 / 1024; // в MB

            } catch (\Exception $e) {
                $results['errors']++;
                if ($detailed) {
                    $this->newLine();
                    $this->error("Ошибка в итерации {$i}: " . $e->getMessage());
                }
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        return $this->calculateStatistics($results);
    }

    private function calculateStatistics(array $results): array
    {
        $esTimes = $results['es_times'];
        $dbTimes = $results['db_times'];
        $memoryUsage = $results['memory_usage'];

        $results['statistics'] = [
            'es' => $this->calculateMetrics($esTimes),
            'db' => !empty($dbTimes) ? $this->calculateMetrics($dbTimes) : null,
            'memory' => $this->calculateMetrics($memoryUsage),
            'error_rate' => ($results['errors'] / $results['iterations']) * 100,
        ];

        return $results;
    }

    private function calculateMetrics(array $values): array
    {
        if (empty($values)) {
            return [];
        }

        sort($values);
        $count = count($values);

        return [
            'min' => min($values),
            'max' => max($values),
            'avg' => array_sum($values) / $count,
            'median' => $values[intval($count / 2)],
            'p95' => $values[intval($count * 0.95)],
            'p99' => $values[intval($count * 0.99)],
        ];
    }

    private function displayDetailedResults(string $query, array $results): void
    {
        $stats = $results['statistics'];

        $this->table(
            ['Метрика', 'Elasticsearch (мс)', 'База данных (мс)', 'Память (MB)'],
            [
                ['Минимум',
                 number_format($stats['es']['min'], 2),
                 $stats['db'] ? number_format($stats['db']['min'], 2) : 'N/A',
                 number_format($stats['memory']['min'], 2)
                ],
                ['Максимум',
                 number_format($stats['es']['max'], 2),
                 $stats['db'] ? number_format($stats['db']['max'], 2) : 'N/A',
                 number_format($stats['memory']['max'], 2)
                ],
                ['Среднее',
                 number_format($stats['es']['avg'], 2),
                 $stats['db'] ? number_format($stats['db']['avg'], 2) : 'N/A',
                 number_format($stats['memory']['avg'], 2)
                ],
                ['Медиана',
                 number_format($stats['es']['median'], 2),
                 $stats['db'] ? number_format($stats['db']['median'], 2) : 'N/A',
                 number_format($stats['memory']['median'], 2)
                ],
                ['95-й процентиль',
                 number_format($stats['es']['p95'], 2),
                 $stats['db'] ? number_format($stats['db']['p95'], 2) : 'N/A',
                 number_format($stats['memory']['p95'], 2)
                ],
            ]
        );

        $this->line("📊 Дополнительная информация:");
        $this->line("   • Найдено результатов: " . number_format($results['total_results']));
        $this->line("   • Процент ошибок: " . number_format($stats['error_rate'], 2) . "%");
    }

    private function displaySummary(array $results): void
    {
        $this->info('📈 СВОДКА РЕЗУЛЬТАТОВ ТЕСТИРОВАНИЯ');
        $this->info(str_repeat('=', 80));

        $tableData = [];
        foreach ($results as $query => $result) {
            $stats = $result['statistics'];
            $queryStr = (string) $query; // Приводим к строке
            $tableData[] = [
                substr($queryStr, 0, 25) . (strlen($queryStr) > 25 ? '...' : ''),
                number_format($stats['es']['avg'], 2),
                number_format($stats['es']['p95'], 2),
                number_format($result['total_results']),
                number_format($stats['memory']['avg'], 2),
                number_format($stats['error_rate'], 1) . '%'
            ];
        }

        $this->table(
            ['Запрос', 'Среднее ES (мс)', '95% ES (мс)', 'Результатов', 'Память (MB)', 'Ошибки'],
            $tableData
        );
    }

    private function generateRecommendations(array $results): void
    {
        $this->newLine();
        $this->info('💡 РЕКОМЕНДАЦИИ ПО ОПТИМИЗАЦИИ');
        $this->info(str_repeat('=', 80));

        $slowQueries = [];
        $highMemoryQueries = [];
        $errorQueries = [];

        foreach ($results as $query => $result) {
            $stats = $result['statistics'];
            $queryStr = (string) $query; // Приводим к строке

            if ($stats['es']['avg'] > 1000) {
                $slowQueries[] = [$queryStr, $stats['es']['avg']];
            }

            if ($stats['memory']['avg'] > 50) {
                $highMemoryQueries[] = [$queryStr, $stats['memory']['avg']];
            }

            if ($stats['error_rate'] > 0) {
                $errorQueries[] = [$queryStr, $stats['error_rate']];
            }
        }

        if (!empty($slowQueries)) {
            $this->warn('🐌 Медленные запросы (>1000мс):');
            foreach ($slowQueries as [$query, $time]) {
                $this->line("   • '{$query}': " . number_format($time, 2) . "мс");
            }
            $this->line('   Рекомендация: Оптимизировать индекс, добавить кэширование');
            $this->newLine();
        }

        if (!empty($highMemoryQueries)) {
            $this->warn('🧠 Запросы с высоким потреблением памяти (>50MB):');
            foreach ($highMemoryQueries as [$query, $memory]) {
                $this->line("   • '{$query}': " . number_format($memory, 2) . "MB");
            }
            $this->line('   Рекомендация: Ограничить размер результатов, оптимизировать загрузку данных');
            $this->newLine();
        }

        if (!empty($errorQueries)) {
            $this->error('❌ Запросы с ошибками:');
            foreach ($errorQueries as [$query, $errorRate]) {
                $this->line("   • '{$query}': " . number_format($errorRate, 1) . "%");
            }
            $this->line('   Рекомендация: Проверить логи, улучшить обработку ошибок');
            $this->newLine();
        }

        // Общие рекомендации
        $esTimes = [];
        foreach ($results as $result) {
            if (isset($result['statistics']['es']['avg'])) {
                $esTimes[] = $result['statistics']['es']['avg'];
            }
        }
        $avgTime = !empty($esTimes) ? array_sum($esTimes) / count($esTimes) : 0;

        if ($avgTime < 100) {
            $this->info('✅ Производительность поиска хорошая (среднее время < 100мс)');
        } elseif ($avgTime < 500) {
            $this->warn('⚠️  Производительность поиска удовлетворительная (среднее время < 500мс)');
            $this->line('   Рекомендация: Рассмотреть возможности оптимизации');
        } else {
            $this->error('🚨 Производительность поиска требует улучшения (среднее время > 500мс)');
            $this->line('   Рекомендации:');
            $this->line('   • Добавить кэширование результатов');
            $this->line('   • Оптимизировать маппинг Elasticsearch');
            $this->line('   • Уменьшить количество возвращаемых полей');
            $this->line('   • Настроить шардинг и репликацию');
        }
    }
}