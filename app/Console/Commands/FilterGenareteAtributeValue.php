<?php

namespace App\Console\Commands;

use App\Domain\Products\Domain\Services\FilterGenerationService;
use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Domain\Products\Domain\Services\FilterCleanupService;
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
                            {--parent-only : Только родительские категории}';

    protected $description = 'Универсальная генерация фильтров с различными стратегиями';

    private FilterGenerationService $filterGenerationService;

    private $stats = [
        'processed_categories' => 0,
        'created_filters' => 0,
        'updated_filters' => 0,
        'skipped_categories' => 0,
        'errors' => 0
    ];

    public function __construct()
    {
        parent::__construct();
        
        // Инициализируем сервисы
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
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

        // Создаем объект с настройками
        $options = FilterGenerationOptions::create(
            $mode,
            $minCoverage,
            $maxValues,
            $batchSize,
            $isForce,
            $isDryRun,
            $parentOnly
        );

        $this->showOptions($options, $categoryId);

        try {
            $categories = $this->getCategoriesToProcess($categoryId, $parentOnly);
            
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
                                    $this->line("⏭️  {$category->name}: {$result->reason}");
                                    $this->stats['skipped_categories']++;
                                } else {
                                    $this->line("✅ {$category->name}: создано {$result->created} фильтров" . 
                                        ($result->totalProducts ? " ({$result->totalProducts} продуктов)" : ""));
                                    $this->stats['created_filters'] += $result->created;
                                }
                            } else {
                                $this->line("🔍 [PREVIEW] {$category->name}: {$result->created} фильтров");
                                $this->stats['created_filters'] += $result->created;
                            }
                            
                            $this->stats['processed_categories']++;
                        } catch (\Exception $e) {
                            $this->stats['errors']++;
                            $this->error("❌ Ошибка обработки категории {$category->id}: " . $e->getMessage());
                        }
                        $progressBar->advance();
                    }
                });
            }

            $progressBar->finish();
            $this->newLine();
            $this->showResults($options);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Критическая ошибка: {$e->getMessage()}");
            return self::FAILURE;
        }
    }

    private function getCategoriesToProcess($categoryId, $parentOnly)
    {
        if ($categoryId) {
            return Category::where('id', $categoryId)->get();
        }

        if ($parentOnly) {
            return Category::whereNull('parent_id')->orderBy('name')->get();
        }

        // Все категории, у которых есть продукты
        return Category::whereExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('product_categories')
                ->whereColumn('product_categories.category_id', 'categories.id');
        })->orderBy('name')->get();
    }







    private function showOptions(FilterGenerationOptions $options, ?int $categoryId): void
    {
        $this->info('⚙️ Параметры генерации:');
        $this->line("   🎯 Категория: " . ($categoryId ?: 'Все категории'));
        $this->line("   🔧 Режим: {$options->getMode()->toString()}");
        $this->line("   🔍 Dry-run: " . ($options->isDryRun() ? 'Да' : 'Нет'));
        $this->line("   💪 Принудительно: " . ($options->isForce() ? 'Да' : 'Нет'));
        $this->line("   📊 Мин. покрытие: {$options->getMinCoverage()}%");
        $this->line("   📈 Макс. значений: {$options->getMaxValues()}");
        $this->line("   👨‍👩‍👧‍👦 Только родительские: " . ($options->isParentOnly() ? 'Да' : 'Нет'));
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
}
