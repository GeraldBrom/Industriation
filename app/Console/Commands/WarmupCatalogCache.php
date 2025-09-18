<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\ProductCacheService;
use App\Domain\Products\Application\Services\FilterCacheService;
use App\Models\Category;
use Illuminate\Console\Command;

class WarmupCatalogCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'catalog:warmup-cache {--popular-only : Прогреть только популярные категории}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Прогревает кэш каталога товаров для улучшения производительности';

    public function __construct(
        private CategoryCacheService $categoryCacheService,
        private ProductCacheService $productCacheService,
        private FilterCacheService $filterCacheService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Начинаем прогрев кэша каталога...');

        // Прогреваем дерево категорий
        $this->info('Прогрев дерева категорий...');
        $this->categoryCacheService->getCategoriesTree();
        $this->line('✓ Дерево категорий загружено в кэш');

        // Прогреваем основной кэш каталога
        $this->info('Прогрев основного кэша каталога...');
        $this->productCacheService->warmupCatalogCache();
        $this->line('✓ Основной кэш каталога прогрет');

        // Получаем популярные или все категории
        if ($this->option('popular-only')) {
            $categories = $this->getPopularCategories();
            $this->info('Прогрев кэша для ' . count($categories) . ' популярных категорий...');
        } else {
            $categories = Category::active()
                ->select(['id'])
                ->get();
            $this->info('Прогрев кэша для ' . count($categories) . ' категорий...');
        }

        $bar = $this->output->createProgressBar(count($categories));
        $bar->start();

        foreach ($categories as $category) {
            // Прогреваем дочерние категории
            $this->categoryCacheService->getChildCategoriesIds($category->id);

            // Прогреваем путь к категории
            $this->categoryCacheService->getCategoryPath($category->id);

            // Прогреваем товары категории (первые 3 страницы)
            $this->productCacheService->warmupPopularCategories([$category->id]);

            // Дополнительный прогрев реальных каталожных запросов
            $categoryIds = array_merge(
                [$category->id],
                $this->categoryCacheService->getChildCategoriesIds($category->id)
            );

            // Прогреваем основной запрос товаров с фильтрами (без фильтров - базовый кэш)
            $this->productCacheService->getProductsByCategoriesWithFilters($categoryIds, [], 1, 40);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Прогреваем фильтры для категорий
        $categoryIds = $categories->pluck('id')->toArray();
        $this->info('Прогрев фильтров для ' . count($categoryIds) . ' категорий...');
        $filterResults = $this->filterCacheService->warmupFiltersCache($categoryIds);

        $successCount = collect($filterResults)->where('success', true)->count();
        $this->line("✓ Фильтры прогреты для {$successCount} из " . count($categoryIds) . ' категорий');

        // Показываем ошибки, если есть
        $errors = collect($filterResults)->where('success', false);
        if ($errors->isNotEmpty()) {
            $this->warn('Ошибки при прогреве фильтров:');
            foreach ($errors as $categoryId => $result) {
                $this->error("Категория {$categoryId}: {$result['error']}");
            }
        }

        $this->newLine();
        $this->info('Кэш каталога успешно прогрет!');
        
        return Command::SUCCESS;
    }

    /**
     * Получить популярные категории
     */
    private function getPopularCategories(): \Illuminate\Support\Collection
    {
        return Category::active()
            ->select(['id'])
            ->where(function ($q) {
                $q->where('is_featured', true)
                  ->orWhereNull('parent_id'); // Корневые категории
            })
            ->orderBy('sort_order')
            ->limit(20)
            ->get();
    }
}
