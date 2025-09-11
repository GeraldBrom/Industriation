<?php

namespace App\Console\Commands;

use App\Domain\Products\Domain\Services\FilterGenerationService;
use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Domain\Products\Domain\Services\FilterCleanupService;
use App\Domain\Products\Domain\Services\FilterGroupingService;
use App\Domain\Products\Domain\Services\FilterSyncService;
use App\Domain\Products\Domain\ValueObjects\FilterGenerationOptions;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FilterGenareteAtributeValue extends Command
{
    protected $signature = 'filters:generate 
                            {category_id? : ID категории для обработки (если не указан - все категории)}
                            {--mode=100-percent : Режим генерации: smart, aggregated, direct, 100-percent}
                            {--dry-run : Показать что будет создано без сохранения}
                            {--force=1 : Перезаписать существующие фильтры}
                            {--min-coverage=100 : Минимальное покрытие продуктов в процентах}
                            {--max-values=200 : Максимальное количество значений в фильтре}
                            {--batch-size=10 : Размер пакета для обработки категорий}
                            {--parent-only : Только родительские категории (имеют дочерние, без фильтров атрибутов)}
                            {--leaf-only : Только листовые категории (конечные, без дочерних)}
                            {--sort-order=smart-alpha-numeric : Сортировка значений: smart-alpha-numeric, count-desc, count-asc, alpha-asc, alpha-desc, value-asc, value-desc}
                            {--sync-groups : Синхронизировать фильтры с группами атрибутов после генерации}
                            {--validate-consistency : Проверить консистентность связей фильтров и групп}
                            {--fix-consistency : Исправить проблемы консистентности}';

    protected $description = 'Универсальная генерация фильтров с различными стратегиями';

    private FilterGenerationService $filterGenerationService;
    private FilterGroupingService $groupingService;
    private FilterSyncService $syncService;

    private $stats = [
        'processed_categories' => 0,
        'created_filters' => 0,
        'updated_filters' => 0,
        'skipped_categories' => 0,
        'synced_filters' => 0,
        'errors' => 0
    ];

    private $processingLogs = [];

    public function __construct()
    {
        parent::__construct();
        
        // Инициализируем сервисы
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
        $this->groupingService = new FilterGroupingService();
        $this->syncService = new FilterSyncService($this->groupingService);
        $this->filterGenerationService = new FilterGenerationService($unitAnalyzer, $typeResolver, $configService, $cleanupService);
    }

    public function handle(): int
    {
        $this->info('🚀 Универсальная генерация фильтров');
        $this->newLine();

        // Получаем параметры команды
        $categoryId = $this->argument('category_id');
        $mode = $this->option('mode') ?: '100-percent';
        $isDryRun = $this->option('dry-run');
        $isForce = $this->option('force') !== false ? true : false;
        $minCoverage = (float) ($this->option('min-coverage') ?: 100);
        $maxValues = (int) ($this->option('max-values') ?: 200);
        $batchSize = (int) ($this->option('batch-size') ?: 10);
        $parentOnly = $this->option('parent-only');
        $leafOnly = $this->option('leaf-only');
        $sortOrder = $this->option('sort-order') ?: 'smart-alpha-numeric';
        $syncGroups = $this->option('sync-groups');
        $validateConsistency = $this->option('validate-consistency');
        $fixConsistency = $this->option('fix-consistency');
        
        // Проверяем взаимоисключающие опции
        if ($parentOnly && $leafOnly) {
            $this->error('❌ Опции --parent-only и --leaf-only взаимоисключающие');
            return self::FAILURE;
        }

        // Создаем объект с настройками
        $options = FilterGenerationOptions::create(
            $mode,
            $minCoverage,
            $maxValues,
            $batchSize,
            $isForce,
            $isDryRun,
            $parentOnly,
            $sortOrder
        );

        $this->showOptions($options, $categoryId, $parentOnly, $leafOnly, $syncGroups, $validateConsistency, $fixConsistency);

        // Обрабатываем специальные команды
        if ($validateConsistency) {
            return $this->handleValidateConsistency();
        }

        if ($fixConsistency) {
            return $this->handleFixConsistency();
        }

        try {
            $categories = $this->getCategoriesToProcess($categoryId, $parentOnly, $leafOnly);
            
            if ($categories->isEmpty()) {
                $this->warn('⚠️ Не найдено категорий для обработки');
                return self::SUCCESS;
            }

            $this->info("📂 Найдено категорий: {$categories->count()}");
            $this->newLine();

            $progressBar = $this->output->createProgressBar($categories->count());
            $progressBar->start();

            $chunks = $categories->chunk($batchSize);

            foreach ($chunks as $chunk) {
                DB::transaction(function() use ($chunk, $options, $progressBar) {
                    foreach ($chunk as $category) {
                        try {
                            $result = $this->filterGenerationService->generateFiltersForCategory($category, $options);
                            
                            if (!$options->isDryRun()) {
                                if ($result->skipped) {
                                    $this->processingLogs[] = [
                                        'type' => 'warning',
                                        'message' => "⏭️  {$category->name}: {$result->reason}"
                                    ];
                                    $this->stats['skipped_categories']++;
                                } else {
                                    $this->processingLogs[] = [
                                        'type' => 'success',
                                        'message' => "✅ {$category->name}: создано {$result->created} фильтров" . 
                                            ($result->totalProducts ? " ({$result->totalProducts} продуктов)" : "")
                                    ];
                                    $this->stats['created_filters'] += $result->created;
                                }
                            } else {
                                $this->processingLogs[] = [
                                    'type' => 'info',
                                    'message' => "🔍 [PREVIEW] {$category->name}: {$result->created} фильтров"
                                ];
                                $this->stats['created_filters'] += $result->created;
                            }
                            
                            $this->stats['processed_categories']++;
                        } catch (\Exception $e) {
                            $this->stats['errors']++;
                            $this->processingLogs[] = [
                                'type' => 'error',
                                'message' => "❌ Ошибка обработки категории {$category->id}: " . $e->getMessage()
                            ];
                        }
                        $progressBar->advance();
                    }
                });
            }

            $progressBar->finish();
            $this->newLine();

            // Выводим детальные логи обработки
            $this->showProcessingLogs();

            // Синхронизируем фильтры с группами атрибутов, если указана опция
            if ($syncGroups && !$options->isDryRun()) {
                $this->handleSyncGroups($categoryId);
            }

            $this->showResults($options);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Критическая ошибка: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    private function getCategoriesToProcess($categoryId, $parentOnly, $leafOnly = false)
    {
        if ($categoryId) {
            return Category::where('id', $categoryId)->get();
        }

        if ($parentOnly) {
            // Родительские категории - категории, у которых ЕСТЬ дочерние категории
            return Category::whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('categories as child')
                    ->whereColumn('child.parent_id', 'categories.id');
            })
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('product_categories')
                    ->whereColumn('product_categories.category_id', 'categories.id');
            })
            ->orderBy('name')->get();
        }

        if ($leafOnly) {
            // Листовые категории - категории без дочерних категорий  
            return Category::whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('categories as child')
                    ->whereColumn('child.parent_id', 'categories.id');
            })
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('product_categories')
                    ->whereColumn('product_categories.category_id', 'categories.id');
            })
            ->orderBy('name')->get();
        }

        // Все категории, у которых есть продукты
        return Category::whereExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('product_categories')
                ->whereColumn('product_categories.category_id', 'categories.id');
        })->orderBy('name')->get();
    }







    private function showOptions(FilterGenerationOptions $options, ?int $categoryId, bool $parentOnly = false, bool $leafOnly = false, bool $syncGroups = false, bool $validateConsistency = false, bool $fixConsistency = false): void
    {
        $this->info('⚙️ Параметры генерации:');
        $this->line("   🎯 Категория: " . ($categoryId ?: 'Все категории'));
        $this->line("   🔧 Режим: {$options->getMode()->toString()}");
        $this->line("   🔍 Dry-run: " . ($options->isDryRun() ? 'Да' : 'Нет'));
        $this->line("   💪 Принудительно: " . ($options->isForce() ? 'Да' : 'Нет'));
        $this->line("   📊 Мин. покрытие: {$options->getMinCoverage()}%");
        $this->line("   📈 Макс. значений: {$options->getMaxValues()}");
        $this->line("   📊 Сортировка значений: {$options->getSortOrder()->getDescription()}");
        $this->line("   👨‍👩‍👧‍👦 Только родительские: " . ($parentOnly ? 'Да (с дочерними)' : 'Нет'));
        $this->line("   🍃 Только листовые: " . ($leafOnly ? 'Да (без дочерних)' : 'Нет'));
        $this->line("   🔗 Синхронизация групп: " . ($syncGroups ? 'Да' : 'Нет'));
        $this->line("   🔍 Проверка консистентности: " . ($validateConsistency ? 'Да' : 'Нет'));
        $this->line("   🔧 Исправление консистентности: " . ($fixConsistency ? 'Да' : 'Нет'));
        $this->newLine();
    }

    private function showResults(FilterGenerationOptions $options): void
    {
        $this->newLine();
        $this->info('📈 Результаты обработки:');
        $this->table(
            ['Статус', 'Количество'],
            [
                ['Обработано категорий', $this->stats['processed_categories']],
                ['Создано фильтров', $this->stats['created_filters']],
                ['Пропущено категорий', $this->stats['skipped_categories']],
                ['Синхронизировано фильтров', $this->stats['synced_filters']],
                ['Ошибок', $this->stats['errors']]
            ]
        );

        if ($options->isDryRun()) {
            $this->warn('🔍 Режим предварительного просмотра - изменения не сохранены');
        } else {
            $this->info('✅ Генерация фильтров завершена!');
            if ($this->stats['created_filters'] > 0) {
                $this->newLine();
                $this->info('💡 Рекомендуется очистить кэш: php artisan cache:clear');
            }
        }
    }

    /**
     * Обрабатывает синхронизацию фильтров с группами атрибутов
     */
    private function handleSyncGroups(?int $categoryId): void
    {
        $this->newLine();
        $this->info('🔗 Синхронизация фильтров с группами атрибутов...');

        try {
            if ($categoryId) {
                $result = $this->syncService->syncCategoryFilters($categoryId);
                $this->stats['synced_filters'] += $result->updated;
                $this->info("✅ Синхронизировано фильтров: {$result->updated}");
            } else {
                $result = $this->syncService->syncAllFilters();
                $this->stats['synced_filters'] += $result->updated;
                $this->info("✅ Синхронизировано фильтров: {$result->updated}");
                
                if ($result->unlinked > 0) {
                    $this->info("🔗 Удалены неверные связи: {$result->unlinked}");
                }
            }
        } catch (\Exception $e) {
            $this->error("❌ Ошибка синхронизации: {$e->getMessage()}");
            $this->stats['errors']++;
        }
    }

    /**
     * Обрабатывает проверку консистентности
     */
    private function handleValidateConsistency(): int
    {
        $this->info('🔍 Проверка консистентности связей фильтров и групп...');
        $this->newLine();

        try {
            $validation = $this->syncService->validateFilterGroupConsistency();

            if ($validation->isValid) {
                $this->info('✅ Все связи консистентны!');
                return self::SUCCESS;
            }

            $this->warn("⚠️ Найдено проблем: {$validation->totalIssues}");
            $this->newLine();

            foreach ($validation->issues as $issue) {
                $this->warn("🔸 {$issue['type']}: {$issue['count']} записей");
            }

            $this->newLine();
            $this->info('💡 Для исправления проблем используйте опцию --fix-consistency');

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Ошибка при проверке консистентности: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    /**
     * Обрабатывает исправление проблем консистентности
     */
    private function handleFixConsistency(): int
    {
        $this->info('🔧 Исправление проблем консистентности...');
        $this->newLine();

        try {
            // Сначала проверяем, есть ли проблемы
            $validation = $this->syncService->validateFilterGroupConsistency();

            if ($validation->isValid) {
                $this->info('✅ Все связи уже консистентны!');
                return self::SUCCESS;
            }

            $this->info("🔧 Исправление {$validation->totalIssues} проблем...");

            $result = $this->syncService->fixConsistencyIssues();

            if ($result->success) {
                $this->info("✅ Исправлено проблем:");
                $this->line("   🔄 Обновлено связей: {$result->updated}");
                $this->line("   🔗 Удалено неверных связей: {$result->unlinked}");
                
                if ($result->groupsCreated > 0) {
                    $this->line("   📁 Создано групп: {$result->groupsCreated}");
                }
            } else {
                $this->error("❌ Ошибка исправления: {$result->error}");
                return self::FAILURE;
            }

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Критическая ошибка при исправлении: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    /**
     * Выводит детальные логи обработки категорий
     */
    private function showProcessingLogs(): void
    {
        if (empty($this->processingLogs)) {
            return;
        }

        $this->newLine();
        $this->info('📋 Детальные результаты обработки:');
        $this->newLine();

        foreach ($this->processingLogs as $log) {
            switch ($log['type']) {
                case 'success':
                    $this->info($log['message']);
                    break;
                case 'warning':
                    $this->warn($log['message']);
                    break;
                case 'error':
                    $this->error($log['message']);
                    break;
                case 'info':
                default:
                    $this->line($log['message']);
                    break;
            }
        }

        $this->newLine();
    }
}
