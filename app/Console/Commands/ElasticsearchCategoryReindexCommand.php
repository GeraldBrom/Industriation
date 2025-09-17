<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CategoryIndexer;
use App\Services\ElasticsearchService;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ElasticsearchCategoryReindexCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:reindex-categories
                            {--batch-size=100 : Размер пакета для индексации}
                            {--category-id= : ID конкретной категории для индексации}
                            {--force : Принудительная переиндексация без подтверждения}
                            {--create-index : Создать индекс если он не существует}
                            {--optimize : Оптимизировать производительность}
                            {--show-progress : Показывать детальный прогресс}
                            {--skip-inactive : Индексировать только активные категории}
                            {--memory-limit=1G : Лимит памяти для процесса}';

    /**
     * The console command description.
     */
    protected $description = 'Переиндексация категорий в Elasticsearch';

    private CategoryIndexer $categoryIndexer;
    private ElasticsearchService $elasticsearch;

    public function __construct(CategoryIndexer $categoryIndexer, ElasticsearchService $elasticsearch)
    {
        parent::__construct();
        $this->categoryIndexer = $categoryIndexer;
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Проверяем подключение к Elasticsearch
        if (!$this->elasticsearch->ping()) {
            $this->error('❌ Нет подключения к Elasticsearch');
            return self::FAILURE;
        }

        // Применяем оптимизации производительности если указан флаг
        if ($this->option('optimize')) {
            $this->applyPerformanceOptimizations();
        }

        $categoryId = $this->option('category-id');
        $batchSize = (int) $this->option('batch-size');
        $createIndex = $this->option('create-index');

        // Проверяем существование индекса
        if (!$this->categoryIndexer->indexExists()) {
            if ($createIndex) {
                $this->info('🔧 Создание индекса категорий...');
                if (!$this->categoryIndexer->createIndex()) {
                    $this->error('❌ Ошибка при создании индекса');
                    return self::FAILURE;
                }
                $this->info('✅ Индекс создан успешно');
            } else {
                $this->error('❌ Индекс категорий не существует. Используйте --create-index для его создания.');
                return self::FAILURE;
            }
        }

        if ($categoryId) {
            return $this->reindexSingleCategory((int) $categoryId);
        } else {
            return $this->reindexAllCategories($batchSize);
        }
    }

    private function reindexSingleCategory(int $categoryId): int
    {
        $this->info("🔄 Переиндексация категории ID: {$categoryId}");

        $category = Category::with(['parent', 'children'])->find($categoryId);

        if (!$category) {
            $this->error("❌ Категория с ID {$categoryId} не найдена");
            return self::FAILURE;
        }

        $startTime = microtime(true);

        if ($this->categoryIndexer->indexCategory($category)) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $this->info("✅ Категория '{$category->name}' (slug: {$category->slug}) переиндексирована за {$duration}мс");
            return self::SUCCESS;
        } else {
            $this->error("❌ Ошибка при переиндексации категории {$categoryId}");
            return self::FAILURE;
        }
    }

    private function reindexAllCategories(int $batchSize): int
    {
        $skipInactive = $this->option('skip-inactive');
        $query = Category::query();

        if ($skipInactive) {
            $query->where('is_active', true);
        }

        $totalCategories = $query->count();

        if ($totalCategories === 0) {
            $this->warn('⚠️  Нет категорий для индексации');
            return self::SUCCESS;
        }

        if (!$this->option('force')) {
            $indexLabel = $skipInactive ? 'активных категорий' : 'категорий';
            if (!$this->confirm("🔄 Переиндексировать {$totalCategories} {$indexLabel} пакетами по {$batchSize}?")) {
                $this->info('ℹ️  Операция отменена');
                return self::SUCCESS;
            }
        }

        $this->info("🚀 Начинаем переиндексацию {$totalCategories} категорий...");
        $this->newLine();

        $processed = 0;
        $errors = 0;
        $startTime = microtime(true);
        $offset = 0;
        $showProgress = $this->option('show-progress');

        while (true) {
            $query = Category::query();

            if ($skipInactive) {
                $query->where('is_active', true);
            }

            $categories = $query->with(['parent', 'children'])
                ->select([
                    'id', 'name', 'slug', 'description', 'is_active', 'is_featured',
                    'status', 'sort_order', 'external_category_id', 'parent_id',
                    'image', 'main_image', 'meta_title', 'meta_description',
                    'meta_keywords', 'attribute_matrix', 'created_at', 'updated_at'
                ])
                ->orderBy('id')
                ->offset($offset)
                ->limit($batchSize)
                ->get();

            if ($categories->isEmpty()) {
                break;
            }

            $batchStartTime = microtime(true);

            try {
                $bulkResult = $this->categoryIndexer->bulkIndexCategories($categories);

                if ($bulkResult) {
                    $processed += $categories->count();

                    if ($showProgress) {
                        $batchDuration = round((microtime(true) - $batchStartTime) * 1000, 2);
                        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
                        $avgPerCategory = round($batchDuration / $categories->count(), 2);
                        $totalElapsed = round(microtime(true) - $startTime, 1);
                        $currentSpeed = $processed > 0 ? round($processed / $totalElapsed, 1) : 0;

                        $lastInfoMessage = "✅ {$categories->count()}шт {$batchDuration}мс | {$memoryUsage}MB | {$currentSpeed}/с";

                        $this->displayProgress($processed, $totalCategories, $lastInfoMessage, $startTime);
                    }
                } else {
                    $errors += $categories->count();
                    if ($showProgress) {
                        $lastInfoMessage = "❌ Ошибка в пакете категорий ID: {$categories->first()->id} - {$categories->last()->id}";
                        $this->displayProgress($processed, $totalCategories, $lastInfoMessage, $startTime);
                    }
                }
            } catch (\Exception $e) {
                $errors += $categories->count();
                if ($showProgress) {
                    $lastInfoMessage = "❌ Исключение в пакете: {$e->getMessage()}";
                    $this->displayProgress($processed, $totalCategories, $lastInfoMessage, $startTime);
                }
            }

            // Оптимизация памяти каждые 1000 категорий
            if ($processed % 1000 === 0 && $processed > 0) {
                gc_collect_cycles();
                if ($showProgress) {
                    $lastInfoMessage = "🧹 Очистка памяти после обработки {$processed} категорий";
                    $this->displayProgress($processed, $totalCategories, $lastInfoMessage, $startTime);
                }
            }

            $offset += $batchSize;

            unset($categories);
        }

        // Финальное отображение прогресса
        if ($showProgress) {
            $this->displayProgress($processed, $totalCategories, "✅ Переиндексация завершена", $startTime);
            $this->newLine();
        }

        // Обновляем индекс
        $this->info('🔄 Обновление индекса Elasticsearch...');
        $this->categoryIndexer->refreshIndex();

        $totalDuration = round(microtime(true) - $startTime, 2);
        $avgSpeed = $totalCategories > 0 ? round($totalCategories / $totalDuration, 2) : 0;

        if ($errors === 0) {
            $this->info("✅ Переиндексация завершена успешно!");
            $this->info("📊 Статистика: {$processed} категорий за {$totalDuration}с (скорость: {$avgSpeed} категорий/сек)");
            return self::SUCCESS;
        } else {
            $this->warn("⚠️  Переиндексация завершена с ошибками:");
            $this->warn("   ✅ Успешно: {$processed}");
            $this->warn("   ❌ Ошибок: {$errors}");
            $this->warn("   ⏱️  Время: {$totalDuration}с");
            return self::FAILURE;
        }
    }

    /**
     * Отображает прогресс в одной строке с прогресс-баром и информацией
     */
    private function displayProgress(int $current, int $total, string $message, float $startTime): void
    {
        $percent = $total > 0 ? round(($current / $total) * 100, 1) : 0;
        $barWidth = 20;
        $filledWidth = $total > 0 ? (int) round(($current / $total) * $barWidth) : 0;

        // Создаем прогресс-бар
        $bar = str_repeat('█', $filledWidth) . str_repeat('░', $barWidth - $filledWidth);

        // Форматируем время
        $elapsed = (int)(microtime(true) - $startTime);
        $elapsedFormatted = $this->formatTime($elapsed);

        // Оценка времени до завершения
        $estimated = ($current > 0 && $elapsed > 0) ? (int)(($total - $current) * $elapsed / $current) : 0;
        $estimatedFormatted = $this->formatTime($estimated);

        // Формируем компактную строку
        $progressLine = sprintf(
            "%d/%d [<fg=green>%s</>] %s%% %s/%s | %s",
            $current,
            $total,
            $bar,
            str_pad((string)$percent, 4, ' ', STR_PAD_LEFT),
            $elapsedFormatted,
            $estimatedFormatted,
            $message
        );

        // Обрезаем строку если она слишком длинная
        $maxLength = 120;
        if (mb_strlen(strip_tags($progressLine)) > $maxLength) {
            $progressLine = mb_substr($progressLine, 0, $maxLength - 3) . '...';
        }

        // Очищаем текущую строку и выводим новую информацию
        $this->output->write("\r\033[K" . $progressLine);
    }

    /**
     * Форматирует время в читаемый вид
     */
    private function formatTime(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        } elseif ($seconds < 3600) {
            return floor($seconds / 60) . 'm ' . ($seconds % 60) . 's';
        } else {
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            return $hours . 'h ' . $minutes . 'm';
        }
    }

    /**
     * Применить оптимизации производительности
     */
    private function applyPerformanceOptimizations(): void
    {
        $this->info('🚀 Применяю оптимизации производительности...');

        // Отключаем логирование запросов к БД
        DB::disableQueryLog();

        // Устанавливаем лимит памяти если указан
        $memoryLimit = $this->option('memory-limit');
        if ($memoryLimit) {
            ini_set('memory_limit', $memoryLimit);
        }

        // Увеличиваем лимит времени выполнения
        set_time_limit(0);
        ini_set('max_execution_time', '0');

        // Оптимизации для работы с сетью (ES)
        ini_set('default_socket_timeout', '300');

        // Оптимизации сборщика мусора
        gc_enable();

        $currentMemory = ini_get('memory_limit');

        $this->comment('   📋 Оптимизации применены:');
        $this->line("   • Отключено логирование запросов к БД");
        $this->line("   • Убран лимит времени выполнения");
        $this->line("   • Память: {$currentMemory}");
        $this->line("   • Оптимизирован сборщик мусора");
        $this->line("   • Настроены сетевые таймауты для ES");
    }
}