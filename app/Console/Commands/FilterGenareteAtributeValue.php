<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ProductAttributeFilter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    private $stats = [
        'processed_categories' => 0,
        'created_filters' => 0,
        'updated_filters' => 0,
        'skipped_categories' => 0,
        'errors' => 0
    ];

    public function handle(): int
    {
        $this->info('🚀 Универсальная генерация фильтров');
        $this->newLine();

        $categoryId = $this->argument('category_id');
        $mode = $this->option('mode') ?: '100-percent';
        $isDryRun = $this->option('dry-run');
        $isForce = $this->option('force') !== false ? true : false; // Принудительно включаем force
        $minCoverage = (float) ($this->option('min-coverage') ?: 100); // По умолчанию 100%
        $maxValues = (int) $this->option('max-values');
        $batchSize = (int) $this->option('batch-size');
        $parentOnly = $this->option('parent-only');

        $this->showOptions($categoryId, $mode, $isDryRun, $isForce, $minCoverage, $maxValues, $parentOnly);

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
                DB::transaction(function() use ($chunk, $mode, $isDryRun, $isForce, $minCoverage, $maxValues, $progressBar) {
                    foreach ($chunk as $category) {
                        try {
                            $this->processCategory($category, $mode, $isDryRun, $isForce, $minCoverage, $maxValues);
                            $this->stats['processed_categories']++;
                        } catch (\Exception $e) {
                            $this->stats['errors']++;
                            $this->error("Ошибка обработки категории {$category->id}: " . $e->getMessage());
                        }
                        $progressBar->advance();
                    }
                });
            }

            $progressBar->finish();
            $this->newLine();
            $this->showResults($isDryRun);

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

    private function processCategory($category, $mode, $isDryRun, $isForce, $minCoverage, $maxValues)
    {
        if (!$isDryRun) {
            $this->line("🔄 Обрабатываем: {$category->name} (ID: {$category->id})");
        }

        // Получаем все категории (включая дочерние)
        $allCategoryIds = $this->getAllCategoryIds($category->id);
        
        // Проверяем количество продуктов
        $totalProducts = $this->getTotalProducts($allCategoryIds);
        
        if ($totalProducts == 0) {
            if (!$isDryRun) {
                $this->line("   ⚠️  Нет продуктов, пропускаем");
            }
            $this->stats['skipped_categories']++;
            return;
        }

        if (!$isDryRun) {
            $this->line("   📦 Продуктов: {$totalProducts}");
        }

        // Проверяем существующие фильтры
        $existingCount = ProductAttributeFilter::where('category_id', $category->id)
            ->where('is_active', true)
            ->count();

        if ($existingCount > 0 && !$isForce) {
            if (!$isDryRun) {
                $this->line("   ⏭️  Уже есть {$existingCount} фильтров, пропускаем");
            }
            $this->stats['skipped_categories']++;
            return;
        }

        // Удаляем существующие фильтры если force
        if ($existingCount > 0 && $isForce && !$isDryRun) {
            DB::table('product_attribute_filters')->where('category_id', $category->id)->delete();
            $this->line("   🗑️  Удалено {$existingCount} существующих фильтров");
        }

        // Генерируем фильтры в зависимости от режима
        $created = $this->generateFilters($category->id, $allCategoryIds, $totalProducts, $mode, $minCoverage, $maxValues, $isDryRun);
        
        if (!$isDryRun) {
            $this->line("   ✅ Создано фильтров: {$created}");
        }
        
        $this->stats['created_filters'] += $created;
    }

    private function getAllCategoryIds($categoryId)
    {
        $sql = "
            WITH RECURSIVE category_tree AS (
                SELECT id, parent_id, name, 0 as level
                FROM categories 
                WHERE id = ?
                
                UNION ALL
                
                SELECT c.id, c.parent_id, c.name, ct.level + 1
                FROM categories c
                INNER JOIN category_tree ct ON c.parent_id = ct.id
                WHERE ct.level < 10
            )
            SELECT id FROM category_tree
        ";

        $result = DB::select($sql, [$categoryId]);
        return collect($result)->pluck('id');
    }

    private function getTotalProducts($allCategoryIds)
    {
        return DB::table('products')
            ->join('product_categories', 'products.id', '=', 'product_categories.product_id')
            ->whereIn('product_categories.category_id', $allCategoryIds)
            ->distinct('products.id')
            ->count('products.id');
    }

    private function generateFilters($categoryId, $allCategoryIds, $totalProducts, $mode, $minCoverage, $maxValues, $isDryRun)
    {
        switch ($mode) {
            case 'aggregated':
                return $this->generateAggregatedFilters($categoryId, $allCategoryIds, $isDryRun);
            
            case 'direct':
                return $this->generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $minCoverage, $maxValues, $isDryRun);
            
            case '100-percent':
                return $this->generate100PercentFilters($categoryId, $allCategoryIds, $totalProducts, $maxValues, $isDryRun);
            
            case 'smart':
            default:
                return $this->generateSmartFilters($categoryId, $allCategoryIds, $totalProducts, $minCoverage, $maxValues, $isDryRun);
        }
    }

    private function generateSmartFilters($categoryId, $allCategoryIds, $totalProducts, $minCoverage, $maxValues, $isDryRun)
    {
        // Умная стратегия: сначала пробуем агрегированные, если не получается - прямые
        $created = $this->generateAggregatedFilters($categoryId, $allCategoryIds, $isDryRun);
        
        if ($created == 0) {
            $created = $this->generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $minCoverage, $maxValues, $isDryRun);
        }
        
        return $created;
    }

    private function generateAggregatedFilters($categoryId, $allCategoryIds, $isDryRun)
    {
        // Получаем дочерние категории (исключая саму категорию)
        $childIds = $allCategoryIds->filter(function($id) use ($categoryId) {
            return $id != $categoryId;
        });

        if ($childIds->isEmpty()) {
            return 0;
        }

        // Получаем уникальные атрибуты из дочерних категорий
        $attributeData = DB::table('product_attribute_filters as paf')
            ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->whereIn('paf.category_id', $childIds)
            ->where('paf.is_active', true)
            ->select(
                'pa.id as attribute_id',
                'pa.name',
                'pa.type',
                DB::raw('COUNT(DISTINCT paf.category_id) as category_count'),
                DB::raw('COUNT(*) as filter_count')
            )
            ->groupBy('pa.id', 'pa.name', 'pa.type')
            ->having('category_count', '>=', 1)
            ->orderBy('category_count', 'desc')
            ->get();

        $created = 0;
        foreach ($attributeData as $attr) {
            if ($this->createAggregatedFilter($categoryId, $attr, $childIds, $isDryRun)) {
                $created++;
            }
        }

        return $created;
    }

    private function generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $minCoverage, $maxValues, $isDryRun)
    {
        $minProducts = max(1, ($totalProducts * $minCoverage / 100));

        // Получаем атрибуты с правильным подсчетом уникальных значений (включая value_from и value_to)
        $attributes = DB::table('product_attribute_values as pav')
            ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
            ->join('product_categories as pc', 'pav.product_id', '=', 'pc.product_id')
            ->whereIn('pc.category_id', $allCategoryIds)
            ->select(
                'pa.id',
                'pa.name',
                'pa.type',
                'pa.is_range',
                DB::raw('COUNT(DISTINCT pav.product_id) as product_count'),
                // Подсчитываем уникальные значения из обеих колонок
                DB::raw('COUNT(DISTINCT CASE WHEN pav.value_from IS NOT NULL AND pav.value_from != "" THEN pav.value_from END) + 
                         COUNT(DISTINCT CASE WHEN pav.value_to IS NOT NULL AND pav.value_to != "" AND pav.value_to != pav.value_from THEN pav.value_to END) as value_count')
            )
            ->groupBy('pa.id', 'pa.name', 'pa.type', 'pa.is_range')
            ->having('product_count', '>=', $minProducts)
            ->having('value_count', '>=', 2)
            ->having('value_count', '<=', $maxValues)
            ->orderBy('product_count', 'desc')
            ->get();

        $created = 0;
        foreach ($attributes as $attr) {
            if ($this->createDirectFilter($categoryId, $attr, $allCategoryIds, $maxValues, $isDryRun)) {
                $created++;
            }
        }

        return $created;
    }

    private function generate100PercentFilters($categoryId, $allCategoryIds, $totalProducts, $maxValues, $isDryRun)
    {
        // Получаем ВСЕ атрибуты без ограничений по покрытию (100% покрытие означает все доступные атрибуты)
        $allAttributes = DB::table('product_attribute_values as pav')
            ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
            ->join('product_categories as pc', 'pav.product_id', '=', 'pc.product_id')
            ->whereIn('pc.category_id', $allCategoryIds)
            ->select(
                'pa.id',
                'pa.name',
                'pa.type',
                'pa.is_range',
                DB::raw('COUNT(DISTINCT pav.product_id) as product_count'),
                // Подсчитываем уникальные значения из обеих колонок
                DB::raw('COUNT(DISTINCT CASE WHEN pav.value_from IS NOT NULL AND pav.value_from != "" THEN pav.value_from END) + 
                         COUNT(DISTINCT CASE WHEN pav.value_to IS NOT NULL AND pav.value_to != "" AND pav.value_to != pav.value_from THEN pav.value_to END) as value_count')
            )
            ->groupBy('pa.id', 'pa.name', 'pa.type', 'pa.is_range')
            ->having('value_count', '>=', 1) // Минимум 1 значение (было 2)
            ->having('value_count', '<=', $maxValues)
            ->orderBy('product_count', 'desc')
            ->get();

        $created = 0;
        foreach ($allAttributes as $attr) {
            // Для 100% покрытия используем максимальные лимиты
            $valueLimit = $maxValues; // Используем максимальный лимит вместо расчета
            if ($this->createDirectFilter($categoryId, $attr, $allCategoryIds, $valueLimit, $isDryRun)) {
                $created++;
            }
        }

        return $created;
    }

    private function getValueLimit($productCount, $totalProducts, $maxValues)
    {
        $coverage = $productCount / $totalProducts;
        
        if ($coverage >= 0.1) { // >= 10%
            return min($maxValues, 200);
        } elseif ($coverage >= 0.01) { // 1-10%
            return min($maxValues, 100);
        } else { // < 1%
            return min($maxValues, 50);
        }
    }

    private function createAggregatedFilter($categoryId, $attributeData, $childIds, $isDryRun)
    {
        // Собираем все значения из дочерних категорий
        $childFilters = ProductAttributeFilter::where('attribute_id', $attributeData->attribute_id)
            ->whereIn('category_id', $childIds)
            ->where('is_active', true)
            ->get();

        $uniqueValues = [];
        $valueId = 1;

        foreach ($childFilters as $childFilter) {
            if ($childFilter->options && is_array($childFilter->options)) {
                // Новый формат: {"values": [{"id": 1, "name": "...", "count": 0}]}
                if (isset($childFilter->options['values'])) {
                    foreach ($childFilter->options['values'] as $value) {
                        $valueName = $value['name'] ?? $value['value'] ?? $value['label'] ?? '';
                        if ($valueName && !isset($uniqueValues[$valueName])) {
                            $uniqueValues[$valueName] = [
                                'id' => $valueId++,
                                'name' => $valueName,
                                'count' => ($value['count'] ?? 0)
                            ];
                        }
                    }
                }
                // Старый формат: [{"label": "...", "value": "..."}]
                else {
                    foreach ($childFilter->options as $option) {
                        if (isset($option['value'])) {
                            $valueName = trim($option['value']);
                            if ($valueName && !isset($uniqueValues[$valueName])) {
                                $uniqueValues[$valueName] = [
                                    'id' => $valueId++,
                                    'name' => $valueName,
                                    'count' => 0
                                ];
                            }
                        }
                    }
                }
            }
        }

        if (empty($uniqueValues)) {
            return false;
        }

        return $this->createFilter($categoryId, $attributeData->attribute_id, $attributeData->name, array_values($uniqueValues), $attributeData->category_count * 10, $isDryRun, false);
    }

    private function createDirectFilter($categoryId, $attr, $allCategoryIds, $valueLimit, $isDryRun)
    {
        // Получаем все значения из value_from и value_to с правильной дедупликацией
        $valuesQuery = "
            SELECT 
                value_name,
                COUNT(*) as count
            FROM (
                SELECT 
                    pav.value_from as value_name,
                    pav.product_id
                FROM product_attribute_values pav
                JOIN product_categories pc ON pav.product_id = pc.product_id
                WHERE pc.category_id IN (" . implode(',', $allCategoryIds->toArray()) . ")
                  AND pav.attribute_id = ?
                  AND pav.value_from IS NOT NULL 
                  AND pav.value_from != ''
                
                UNION ALL
                
                SELECT 
                    pav.value_to as value_name,
                    pav.product_id
                FROM product_attribute_values pav
                JOIN product_categories pc ON pav.product_id = pc.product_id
                WHERE pc.category_id IN (" . implode(',', $allCategoryIds->toArray()) . ")
                  AND pav.attribute_id = ?
                  AND pav.value_to IS NOT NULL 
                  AND pav.value_to != ''
                  AND pav.value_to != pav.value_from
            ) as all_values
            GROUP BY value_name
            ORDER BY count DESC, value_name ASC
            LIMIT ?
        ";

        $values = DB::select($valuesQuery, [$attr->id, $attr->id, $valueLimit]);

        if (empty($values)) {
            return false;
        }

        $filterValues = [];
        $valueId = 1;

        foreach ($values as $value) {
            $cleanValue = trim($value->value_name);
            if (!empty($cleanValue) && strlen($cleanValue) <= 255) {
                $filterValues[] = [
                    'id' => $valueId++,
                    'name' => $cleanValue,
                    'count' => $value->count
                ];
            }
        }

        if (empty($filterValues)) {
            return false;
        }

        return $this->createFilter($categoryId, $attr->id, $attr->name, $filterValues, $attr->product_count, $isDryRun, $attr->is_range ?? false);
    }

    private function createFilter($categoryId, $attributeId, $attributeName, $filterValues, $priority, $isDryRun, $isRange = false)
    {
        $filterType = $this->determineFilterType($filterValues, $attributeName, $isRange);

        if ($isDryRun) {
            $this->line("     [PREVIEW] {$attributeName} (тип: {$filterType}, значений: " . count($filterValues) . ")");
            return true;
        }

        // Получаем единицу измерения из атрибута
        $unit = $this->getAttributeUnit($attributeId);

        // Формируем опции в зависимости от типа фильтра
        $options = $this->buildFilterOptions($filterType, $filterValues);

        try {
            // Создаем уникальный slug
            $baseSlug = Str::slug($attributeName);
            $slug = $baseSlug;
            $counter = 1;
            
            while (ProductAttributeFilter::where('slug', $slug)->where('category_id', $categoryId)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            ProductAttributeFilter::create([
                'attribute_id' => $attributeId,
                'category_id' => $categoryId,
                'name' => $attributeName,
                'slug' => $slug,
                'type' => $filterType,
                'options' => $options,
                'is_active' => true,
                'priority' => $priority,
                'unit' => $unit
            ]);

            return true;
        } catch (\Exception $e) {
            $this->error("     ❌ Ошибка создания фильтра {$attributeName}: " . $e->getMessage());
            return false;
        }
    }

    private function getAttributeUnit($attributeId)
    {
        $attribute = DB::table('product_attributes')
            ->where('id', $attributeId)
            ->first(['unit']);
        
        return $attribute ? $attribute->unit : null;
    }

    private function buildFilterOptions($filterType, $filterValues)
    {
        if ($filterType === 'range') {
            // Для range фильтров нужны min/max значения
            $numericValues = [];
            foreach ($filterValues as $value) {
                if (is_numeric($value['name'])) {
                    $numericValues[] = (float) $value['name'];
                }
            }

            if (empty($numericValues)) {
                // Если нет числовых значений, возвращаем как select
                return ['values' => $filterValues];
            }

            return [
                'min' => min($numericValues),
                'max' => max($numericValues),
                'step' => $this->calculateStep($numericValues)
            ];
        }

        // Для select фильтров возвращаем значения
        return ['values' => $filterValues];
    }

    private function calculateStep($numericValues)
    {
        if (empty($numericValues)) {
            return 1;
        }

        $range = max($numericValues) - min($numericValues);
        
        if ($range <= 10) return 0.1;
        if ($range <= 100) return 1;
        if ($range <= 1000) return 10;
        
        return 100;
    }

    private function determineFilterType($filterValues, $attributeName, $isRange = false)
    {
        $valueCount = count($filterValues);
        
        // Если атрибут помечен как диапазон в базе данных
        if ($isRange) {
            return 'range';
        }
        
        // Проверяем, является ли это числовым диапазоном
        $numericCount = 0;
        foreach (array_slice($filterValues, 0, min(10, $valueCount)) as $value) {
            if (is_numeric($value['name'])) {
                $numericCount++;
            }
        }
        
        $isNumeric = ($numericCount / min(10, $valueCount)) > 0.8;
        
        // Специальные правила для числовых атрибутов
        $lowerName = mb_strtolower($attributeName);
        
        // Ключевые слова, которые указывают на диапазон
        $rangeKeywords = [
            'диаметр', 'размер', 'длина', 'ширина', 'высота', 'вес', 'объем',
            'температура', 'давление', 'мощность', 'напряжение', 'ток',
            'скорость', 'частота', 'расход', 'производительность'
        ];
        
        $hasRangeKeyword = false;
        foreach ($rangeKeywords as $keyword) {
            if (strpos($lowerName, $keyword) !== false) {
                $hasRangeKeyword = true;
                break;
            }
        }
        
        // Если это числовые значения и их много, или есть ключевые слова диапазона - делаем range
        if (($isNumeric && $valueCount > 10) || ($isNumeric && $hasRangeKeyword)) {
            return 'range';
        }
        
        // Все остальные случаи - select
        return 'select';
    }

    private function showOptions($categoryId, $mode, $isDryRun, $isForce, $minCoverage, $maxValues, $parentOnly)
    {
        $this->info('⚙️ Параметры генерации:');
        $this->line("   🎯 Категория: " . ($categoryId ?: 'Все категории'));
        $this->line("   🔧 Режим: {$mode}");
        $this->line("   🔍 Dry-run: " . ($isDryRun ? 'Да' : 'Нет'));
        $this->line("   💪 Принудительно: " . ($isForce ? 'Да' : 'Нет'));
        $this->line("   📊 Мин. покрытие: {$minCoverage}%");
        $this->line("   📈 Макс. значений: {$maxValues}");
        $this->line("   👨‍👩‍👧‍👦 Только родительские: " . ($parentOnly ? 'Да' : 'Нет'));
        $this->newLine();
    }

    private function showResults($isDryRun)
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

        if ($isDryRun) {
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
