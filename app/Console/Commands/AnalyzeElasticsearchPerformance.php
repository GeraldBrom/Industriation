<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ElasticsearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AnalyzeElasticsearchPerformance extends Command
{
    protected $signature = 'elasticsearch:analyze-performance
                            {--tail=100 : Количество последних записей логов для анализа}';

    protected $description = 'Анализ производительности операций с Elasticsearch';

    private ElasticsearchService $elasticsearch;

    public function __construct(ElasticsearchService $elasticsearch)
    {
        parent::__construct();
        $this->elasticsearch = $elasticsearch;
    }

    public function handle(): int
    {
        $this->info('📊 Анализ производительности Elasticsearch...');

        // 1. Проверяем статус кластера
        $this->analyzeClusterHealth();
        
        // 2. Анализируем индексы
        $this->analyzeIndicesPerformance();
        
        // 3. Анализируем логи
        $this->analyzePerformanceLogs();
        
        // 4. Рекомендации по оптимизации
        $this->provideOptimizationRecommendations();

        return self::SUCCESS;
    }

    private function analyzeClusterHealth(): void
    {
        $this->info('🔍 Проверка состояния кластера...');
        
        try {
            $client = $this->elasticsearch->getClient();
            $health = $client->cluster()->health()->asArray();
            
            $status = $health['status'] ?? 'unknown';
            $statusEmoji = match($status) {
                'green' => '🟢',
                'yellow' => '🟡',
                'red' => '🔴',
                default => '❓'
            };
            
            $this->line("   Статус кластера: {$statusEmoji} {$status}");
            $this->line("   Активные ноды: {$health['number_of_nodes']}");
            $this->line("   Активные шарды: {$health['active_shards']}");
            $this->line("   Неактивные шарды: {$health['unassigned_shards']}");
            
        } catch (\Exception $e) {
            $this->error("Ошибка при получении статуса кластера: {$e->getMessage()}");
        }
    }

    private function analyzeIndicesPerformance(): void
    {
        $this->info('📈 Анализ производительности индексов...');
        
        try {
            $indexName = $this->elasticsearch->getIndexName('products');
            $client = $this->elasticsearch->getClient();
            
            // Получаем статистику индекса
            $stats = $client->indices()->stats(['index' => $indexName])->asArray();
            $indexStats = $stats['indices'][$indexName] ?? null;
            
            if ($indexStats) {
                $primaries = $indexStats['primaries'];
                $total = $indexStats['total'];
                
                $this->line("   Индекс: {$indexName}");
                $this->line("   Размер: " . $this->formatBytes($primaries['store']['size_in_bytes'] ?? 0));
                $this->line("   Документов: " . number_format($primaries['docs']['count'] ?? 0));
                $this->line("   Операций индексирования: " . number_format($primaries['indexing']['index_total'] ?? 0));
                $this->line("   Время индексирования: " . round(($primaries['indexing']['index_time_in_millis'] ?? 0) / 1000, 2) . 'сек');
                $this->line("   Поисковых запросов: " . number_format($primaries['search']['query_total'] ?? 0));
                $this->line("   Время поиска: " . round(($primaries['search']['query_time_in_millis'] ?? 0) / 1000, 2) . 'сек');
                
                // Средняя скорость
                $indexTime = ($primaries['indexing']['index_time_in_millis'] ?? 1) / 1000;
                $indexCount = $primaries['indexing']['index_total'] ?? 1;
                $avgIndexTime = round(($indexTime / $indexCount) * 1000, 2);
                $this->line("   ⚡ Среднее время индексирования: {$avgIndexTime}мс/документ");
                
            } else {
                $this->warn("   Не удалось получить статистику для индекса {$indexName}");
            }
            
        } catch (\Exception $e) {
            $this->error("Ошибка при анализе индексов: {$e->getMessage()}");
        }
    }

    private function analyzePerformanceLogs(): void
    {
        $this->info('📋 Анализ логов производительности...');
        
        $logPath = storage_path('logs/laravel.log');
        if (!file_exists($logPath)) {
            $this->warn('   Файл логов не найден');
            return;
        }
        
        $tail = (int) $this->option('tail');
        // Читаем файл напрямую (совместимо с Windows)
        $lines = file($logPath);
        $lines = array_slice($lines, -$tail); // Берем последние $tail строк
        $output = implode("\n", array_filter($lines, function($line) {
            return stripos($line, 'bulk index performance') !== false;
        }));
        if (empty($output)) {
            $this->line('   Логи производительности не найдены');
            return;
        }
        
        $lines = array_filter(explode("\n", $output));
        $totalTime = 0;
        $docPrepTime = 0;
        $esTime = 0;
        $count = 0;
        
        foreach ($lines as $line) {
            if (preg_match('/Total=(\d+)ms.*DocPrep=(\d+)ms.*ES=(\d+)ms/', $line, $matches)) {
                $totalTime += (int)$matches[1];
                $docPrepTime += (int)$matches[2];
                $esTime += (int)$matches[3];
                $count++;
            }
        }
        
        if ($count > 0) {
            $avgTotal = round($totalTime / $count, 2);
            $avgDocPrep = round($docPrepTime / $count, 2);
            $avgEs = round($esTime / $count, 2);
            
            $this->line("   📊 Статистика по {$count} медленным пакетам (>1сек):");
            $this->line("   Среднее общее время: {$avgTotal}мс");
            $this->line("   Среднее время подготовки: {$avgDocPrep}мс");
            $this->line("   Среднее время ES: {$avgEs}мс");
            
            $docPrepPercent = round(($avgDocPrep / $avgTotal) * 100, 1);
            $esPercent = round(($avgEs / $avgTotal) * 100, 1);
            
            $this->line("   🔍 Распределение времени:");
            $this->line("     - Подготовка документов: {$docPrepPercent}%");
            $this->line("     - Elasticsearch: {$esPercent}%");
        }
    }

    private function provideOptimizationRecommendations(): void
    {
        $this->info('💡 Рекомендации по оптимизации:');
        
        $this->line('   1. Оптимальный размер пакета: 300-500 товаров для стабильности');
        $this->line('   2. Запускайте переиндексацию в off-peak часы');
        $this->line('   3. Рассмотрите использование --skip-inactive для быстрой переиндексации');
        $this->line('   4. Мониторьте использование памяти и CPU');
        $this->line('   5. Убедитесь что Elasticsearch имеет достаточно heap memory');
        
        // Проверяем загрузку системы (только для Unix)
        if (function_exists('sys_getloadavg')) {
            $loadAvg = sys_getloadavg();
            if ($loadAvg && $loadAvg[0] > 2.0) {
                $this->warn("   ⚠️  Высокая загрузка системы: {$loadAvg[0]}. Уменьшите размер пакета.");
            }
        }
        
        $memoryUsage = memory_get_usage(true) / 1024 / 1024;
        if ($memoryUsage > 100) {
            $this->warn("   ⚠️  Высокое использование памяти: {$memoryUsage}MB");
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $factor = floor((strlen((string)$bytes) - 1) / 3);
        return sprintf("%.2f %s", $bytes / pow(1024, $factor), $units[$factor]);
    }
}
