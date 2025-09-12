<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\ValueObjects\FilterGenerationOptions;
use App\Domain\Products\Domain\ValueObjects\FilterGenerationMode;
use App\Domain\Products\Domain\ValueObjects\FilterType;
use App\Domain\Products\Domain\ValueObjects\FilterUnit;
use App\Models\Category;
use App\Models\ProductAttributeFilter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FilterGenerationService
{
    public function __construct(
        private readonly AttributeUnitAnalyzer $unitAnalyzer,
        private readonly FilterTypeResolver $typeResolver,
        private readonly FilterConfigurationService $configService,
        private readonly FilterCleanupService $cleanupService
    ) {}

    /**
     * Генерирует фильтры для категории
     */
    public function generateFiltersForCategory(
        Category $category, 
        FilterGenerationOptions $options
    ): FilterGenerationResult {
        // Получаем все категории (включая дочерние)
        $allCategoryIds = $this->getAllCategoryIds($category->id);
        
        // Проверяем количество продуктов
        $totalProducts = $this->getTotalProducts($allCategoryIds);
        
        if ($totalProducts === 0) {
            return new FilterGenerationResult(
                category: $category,
                created: 0,
                skipped: true,
                reason: 'Нет продуктов в категории'
            );
        }

        // Проверяем существующие фильтры
        $existingCount = $this->getExistingFiltersCount($category->id);
        
        if ($existingCount > 0 && !$options->isForce()) {
            return new FilterGenerationResult(
                category: $category,
                created: 0,
                skipped: true,
                reason: "Уже есть {$existingCount} фильтров"
            );
        }

        // Удаляем существующие фильтры если force (сохраняя фильтры из исключенных групп)
        if ($existingCount > 0 && $options->isForce() && !$options->isDryRun()) {
            $this->cleanupService->deleteFiltersExceptExcludedGroups($category->id);
        }

        // Генерируем фильтры в зависимости от режима
        $created = $this->generateFilters(
            $category->id,
            $allCategoryIds,
            $totalProducts,
            $options
        );
        
        return new FilterGenerationResult(
            category: $category,
            created: $created,
            skipped: false,
            totalProducts: $totalProducts,
            deletedExisting: $existingCount > 0 && $options->isForce()
        );
    }

    /**
     * Получает все ID категорий включая дочерние
     */
    private function getAllCategoryIds(int $categoryId): Collection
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

    /**
     * Получает общее количество продуктов в категориях
     */
    private function getTotalProducts(Collection $allCategoryIds): int
    {
        return DB::table('products')
            ->join('product_categories', 'products.id', '=', 'product_categories.product_id')
            ->whereIn('product_categories.category_id', $allCategoryIds)
            ->distinct('products.id')
            ->count('products.id');
    }

    private function getExistingFiltersCount(int $categoryId): int
    {
        return ProductAttributeFilter::where('category_id', $categoryId)
            ->where('is_active', true)
            ->count();
    }


    /**
     * Генерирует фильтры в зависимости от режима
     */
    private function generateFilters(
        int $categoryId,
        Collection $allCategoryIds,
        int $totalProducts,
        FilterGenerationOptions $options
    ): int {
        return match ($options->getMode()) {
            FilterGenerationMode::AGGREGATED => $this->generateAggregatedFilters($categoryId, $allCategoryIds, $options),
            FilterGenerationMode::DIRECT => $this->generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $options),
            FilterGenerationMode::HUNDRED_PERCENT => $this->generate100PercentFilters($categoryId, $allCategoryIds, $totalProducts, $options),
            FilterGenerationMode::SMART => $this->generateSmartFilters($categoryId, $allCategoryIds, $totalProducts, $options),
        };
    }

    private function generateSmartFilters(
        int $categoryId,
        Collection $allCategoryIds,
        int $totalProducts,
        FilterGenerationOptions $options
    ): int {
        // Умная стратегия: сначала пробуем агрегированные, если не получается - прямые
        $created = $this->generateAggregatedFilters($categoryId, $allCategoryIds, $options);
        
        if ($created === 0) {
            $created = $this->generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $options);
        }
        
        return $created;
    }

    private function generateAggregatedFilters(int $categoryId, Collection $allCategoryIds, FilterGenerationOptions $options): int
    {
        // Получаем дочерние категории (исключая саму категорию)
        $childIds = $allCategoryIds->filter(fn($id) => $id != $categoryId);

        if ($childIds->isEmpty()) {
            return 0;
        }

        // ИСПРАВЛЕНИЕ: Получаем уникальные атрибуты из дочерних категорий,
        // но только те, которые принадлежат к группам целевой категории или её дочерних
        $attributeData = DB::table('product_attribute_filters as paf')
            ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->leftJoin('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->whereIn('paf.category_id', $childIds)
            ->where('paf.is_active', true)
            ->where(function($query) use ($allCategoryIds) {
                $query->whereIn('pag.category_id', $allCategoryIds)
                      ->orWhereNull('pa.group_id'); // Включаем атрибуты без группы
            })
            ->select(
                'pa.id as attribute_id',
                'pa.name',
                'pa.type',
                'pag.id as group_id',
                'pag.name as group_name',
                'pag.category_id as group_category_id',
                DB::raw('COUNT(DISTINCT paf.category_id) as category_count'),
                DB::raw('COUNT(*) as filter_count')
            )
            ->groupBy('pa.id', 'pa.name', 'pa.type', 'pag.id', 'pag.name', 'pag.category_id')
            ->having('category_count', '>=', 1)
            ->orderBy('category_count', 'desc')
            ->get();

        $created = 0;
        foreach ($attributeData as $attr) {
            if ($this->createAggregatedFilter($categoryId, $attr, $childIds, $options)) {
                $created++;
            }
        }

        return $created;
    }

    private function generateDirectFilters(
        int $categoryId,
        Collection $allCategoryIds,
        int $totalProducts,
        FilterGenerationOptions $options
    ): int {
        $minProducts = $options->getMinProductsThreshold($totalProducts);
        
        // Оптимизированный запрос: разбиваем на два этапа для лучшей производительности
        $attributes = $this->getAttributesForDirectFiltersOptimized($allCategoryIds, $minProducts, $options);

        $created = 0;
        foreach ($attributes as $attr) {
            // Проверяем специальные исключения из конфигурации
            $isSpecialException = $this->configService->isSpecialException($attr->name, $attr->group_name);
            
            // Проверяем, не исключена ли группа атрибутов (кроме специальных исключений)
            if (!$isSpecialException && 
                $attr->group_name && 
                $this->configService->isAttributeGroupExcluded($attr->group_name, $attr->group_id_actual)) {
                continue; // Пропускаем атрибуты из исключенных групп
            }
            
            if ($this->createDirectFilter($categoryId, $attr, $allCategoryIds, $options)) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Оптимизированная версия получения атрибутов для генерации фильтров
     * Разбивает сложный запрос на два этапа для лучшей производительности
     */
    private function getAttributesForDirectFiltersOptimized(
        Collection $allCategoryIds,
        int $minProducts,
        FilterGenerationOptions $options
    ): Collection {
        // Кэш ключ основан на категориях и параметрах (включаем основную категорию для правильного кэша)
        $cacheKey = 'filter_attributes:' . md5($allCategoryIds->implode(',') . ':' . $minProducts . ':' . $options->getMode()->toString() . ':fixed_groups');
        
        // Если не форсированное обновление и есть кэш, используем его
        if (!$options->isForce() && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Этап 1: Быстро получаем базовую информацию об атрибутах и их группах
        // ИСПРАВЛЕНИЕ: берем только атрибуты из групп, принадлежащих текущей категории или её дочерним
        $baseAttributes = DB::table('product_attributes as pa')
            ->leftJoin('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->where(function($query) use ($allCategoryIds) {
                $query->whereIn('pag.category_id', $allCategoryIds)
                      ->orWhereNull('pa.group_id'); // Включаем атрибуты без группы
            })
            ->select(
                'pa.id',
                'pa.name', 
                'pa.type',
                'pa.is_range',
                'pa.group_id',
                'pag.id as group_id_actual',
                'pag.name as group_name',
                'pag.category_id as group_category_id'
            )
            ->get()
            ->keyBy('id');

        if ($baseAttributes->isEmpty()) {
            return collect();
        }

        // Этап 2: Эффективный подсчет продуктов и значений для каждого атрибута
        // Используя новые составные индексы
        $categoryIds = $allCategoryIds->implode(',');
        $minValueCount = $options->getMode() === FilterGenerationMode::HUNDRED_PERCENT ? 1 : 2;
        
        // Улучшенная логика: добавляем ограничения на максимальное количество значений
        // чтобы исключить атрибуты типа "Артикул" с тысячами уникальных значений
        $maxValueCount = 500; // Максимальное количество уникальных значений для создания фильтра
        
        $statisticsQuery = "
            SELECT 
                pav.attribute_id,
                COUNT(DISTINCT pav.product_id) as product_count,
                (
                    COUNT(DISTINCT CASE WHEN pav.value_from IS NOT NULL AND pav.value_from != '' THEN pav.value_from END) +
                    COUNT(DISTINCT CASE WHEN pav.value_to IS NOT NULL AND pav.value_to != '' AND pav.value_to != pav.value_from THEN pav.value_to END) +
                    COUNT(DISTINCT CASE WHEN pav.value IS NOT NULL AND pav.value != '' AND pav.value_from IS NULL AND pav.value_to IS NULL THEN pav.value END)
                ) as value_count
            FROM product_attribute_values pav
            INNER JOIN product_categories pc ON pav.product_id = pc.product_id
            WHERE pc.category_id IN ({$categoryIds})
              AND pav.attribute_id IN (" . $baseAttributes->keys()->implode(',') . ")
            GROUP BY pav.attribute_id
            HAVING product_count >= {$minProducts} 
              AND value_count >= {$minValueCount}
              AND value_count <= {$maxValueCount}
            ORDER BY product_count DESC
        ";
        
        $statistics = collect(DB::select($statisticsQuery))->keyBy('attribute_id');
        

        // Этап 3: Объединяем данные
        $result = collect();
        foreach ($statistics as $attributeId => $stats) {
            if (isset($baseAttributes[$attributeId])) {
                $attribute = $baseAttributes[$attributeId];
                $attribute->product_count = $stats->product_count;
                $attribute->value_count = $stats->value_count;
                $result->push($attribute);
            }
        }

        // Кэшируем результат на 1 час
        Cache::put($cacheKey, $result, 3600);

        return $result;
    }

    private function generate100PercentFilters(
        int $categoryId,
        Collection $allCategoryIds,
        int $totalProducts,
        FilterGenerationOptions $options
    ): int {
        return $this->generateDirectFilters($categoryId, $allCategoryIds, $totalProducts, $options);
    }

    private function createDirectFilter(
        int $categoryId,
        \stdClass $attr,
        Collection $allCategoryIds,
        FilterGenerationOptions $options
    ): bool {
        // Анализируем единицы измерения для выбора источника значений
        $unitAnalysis = $this->unitAnalyzer->analyzeUnits($attr->id, $allCategoryIds);
        $useValueField = !$unitAnalysis->hasConsistentUnit;
        
        // Проверяем возможность range типа
        $canBeRange = $this->unitAnalyzer->canBeRangeType($attr->id, $allCategoryIds);
        
        // Получаем максимальное количество значений из конфигурации
        $maxValues = min(
            $options->getMaxValues(),
            $this->configService->getMaxValuesForFilter(
                $this->typeResolver->determineOriginalFilterType($filterValues = [], $attr->name, $canBeRange)
            )
        );

        // Получаем значения
        $filterValues = $this->getFilterValues(
            $attr->id,
            $allCategoryIds,
            $useValueField,
            $maxValues,
            $options
        );

        if (empty($filterValues)) {
            return false;
        }

        // Определяем название фильтра с учетом единицы измерения
        $filterName = $attr->name;
        if (!$unitAnalysis->commonUnit->isEmpty() && !$useValueField) {
            $filterName = $attr->name . ' (' . $unitAnalysis->commonUnit->toString() . ')';
        }

        // Определяем тип фильтра с учетом конфигурации и исключений групп
        try {
            $filterType = $this->typeResolver->resolveFilterType(
                $filterValues, 
                $filterName, 
                $canBeRange,
                $attr->group_name ?? null,
                $attr->group_id_actual ?? null
            );
        } catch (\InvalidArgumentException $e) {
            // Группа атрибутов исключена, не создаем фильтр
            return false;
        }

        $result = $this->createFilter(
            $categoryId,
            $attr->id,
            $attr->group_id_actual ?? null,
            $filterName,
            $filterValues,
            (int) $attr->product_count,
            $filterType,
            $unitAnalysis->commonUnit,
            $options
        );

        return $result;
    }

    private function getFilterValues(int $attributeId, Collection $allCategoryIds, bool $useValueField, int $limit, FilterGenerationOptions $options): array
    {
        $dbDriver = DB::connection()->getDriverName();
        $orderClause = $options->getSortOrder()->getSqlOrderClause($dbDriver);
        
        if ($useValueField) {
            $valuesQuery = "
                SELECT 
                    pav.value as value_name,
                    COUNT(*) as count
                FROM product_attribute_values pav
                JOIN product_categories pc ON pav.product_id = pc.product_id
                WHERE pc.category_id IN (" . implode(',', $allCategoryIds->toArray()) . ")
                  AND pav.attribute_id = ?
                  AND pav.value IS NOT NULL 
                  AND pav.value != ''
                GROUP BY pav.value
                ORDER BY {$orderClause}
                LIMIT ?
            ";
            
            $values = DB::select($valuesQuery, [$attributeId, $limit]);
        } else {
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
                ORDER BY {$orderClause}
                LIMIT ?
            ";
            
            $values = DB::select($valuesQuery, [$attributeId, $attributeId, $limit]);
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

        return $filterValues;
    }

    private function createAggregatedFilter(
        int $categoryId,
        \stdClass $attributeData,
        Collection $childIds,
        FilterGenerationOptions $options
    ): bool {
        // Собираем все значения из дочерних категорий
        $childFilters = ProductAttributeFilter::where('attribute_id', $attributeData->attribute_id)
            ->whereIn('category_id', $childIds)
            ->where('is_active', true)
            ->get();

        $uniqueValues = [];
        $valueId = 1;

        foreach ($childFilters as $childFilter) {
            if ($childFilter->options && is_array($childFilter->options)) {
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
                } else {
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

        $filterType = $this->typeResolver->resolveFilterType(
            array_values($uniqueValues),
            $attributeData->name,
            false
        );

        return $this->createFilter(
            $categoryId,
            $attributeData->attribute_id,
            $attributeData->group_id ?? null, // ИСПРАВЛЕНИЕ: теперь используем правильный group_id из группы атрибутов
            $attributeData->name,
            array_values($uniqueValues),
            $attributeData->category_count * 10,
            $filterType,
            FilterUnit::empty(),
            $options
        );
    }

    private function createFilter(
        int $categoryId,
        int $attributeId,
        ?int $attributeGroupId,
        string $attributeName,
        array $filterValues,
        int $priority,
        FilterType $filterType,
        FilterUnit $unit,
        FilterGenerationOptions $options
    ): bool {
        if ($options->isDryRun()) {
            return true; // В dry-run режиме просто возвращаем success
        }

        // Для фильтров типа "group" всегда полностью удаляем существующие дублирующие записи (hard delete)
        if ($filterType === FilterType::GROUP) {
            $this->hardDeleteExistingGroupFilters($categoryId, $attributeId, $attributeGroupId);
        }

        // Формируем опции в зависимости от типа фильтра
        $filterOptions = $this->buildFilterOptions($filterType, $filterValues);

        try {
            // Создаем уникальный slug из транслитерации имени + id_filter
            $baseSlug = Str::slug($attributeName) . '-' . $attributeId;
            $slug = $baseSlug;
            $counter = 1;

            while (ProductAttributeFilter::where('slug', $slug)->where('category_id', $categoryId)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            ProductAttributeFilter::create([
                'attribute_id' => $attributeId,
                'attribute_group_id' => $attributeGroupId,
                'category_id' => $categoryId,
                'name' => $attributeName,
                'slug' => $slug,
                'type' => $filterType->toString(),
                'options' => $filterOptions,
                'is_active' => true,
                'priority' => $priority,
                'unit' => $unit->toString() ?: null
            ]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Удаляет существующие фильтры типа "group" с теми же параметрами
     * чтобы избежать дублирования при повторной генерации
     */
    private function removeExistingGroupFilters(
        int $categoryId,
        int $attributeId,
        ?int $attributeGroupId
    ): void {
        $query = ProductAttributeFilter::where('category_id', $categoryId)
            ->where('attribute_id', $attributeId)
            ->where('type', FilterType::GROUP->toString());

        // Если есть группа атрибутов, фильтруем и по ней
        if ($attributeGroupId !== null) {
            $query->where('attribute_group_id', $attributeGroupId);
        }

        // Удаляем существующие записи (soft delete)
        $deletedCount = $query->count();
        $query->delete();

        // Логирование для отладки (если нужно)
        if ($deletedCount > 0) {
            logger("Удалено {$deletedCount} дублирующих фильтров типа 'group' для категории {$categoryId}, атрибут {$attributeId}");
        }
    }

    /**
     * Полностью удаляет (hard delete) существующие фильтры типа "group" с теми же параметрами
     * чтобы избежать дублирования при повторной генерации
     */
    private function hardDeleteExistingGroupFilters(
        int $categoryId,
        int $attributeId,
        ?int $attributeGroupId
    ): void {
        $query = ProductAttributeFilter::withTrashed()
            ->where('category_id', $categoryId)
            ->where('attribute_id', $attributeId)
            ->where('type', FilterType::GROUP->toString());

        // Если есть группа атрибутов, фильтруем и по ней
        if ($attributeGroupId !== null) {
            $query->where('attribute_group_id', $attributeGroupId);
        }

        // Полностью удаляем существующие записи (hard delete)
        $deletedCount = $query->count();
        $query->forceDelete();

        // Логирование для отладки (если нужно)
        if ($deletedCount > 0) {
            logger("Hard удалено {$deletedCount} фильтров типа 'group' для категории {$categoryId}, атрибут {$attributeId}");
        }
    }

    private function buildFilterOptions(FilterType $filterType, array $filterValues): array
    {
        if ($filterType->isRange()) {
            // Для range фильтров извлекаем все числовые значения
            $numericValues = [];
            
            foreach ($filterValues as $value) {
                $extractedValues = $this->extractNumericValues($value['name']);
                $numericValues = array_merge($numericValues, $extractedValues);
            }

            // Range тип ВСЕГДА должен возвращать min/max/step формат
            if (empty($numericValues)) {
                // Если не удалось извлечь числовые значения, используем индексы
                $numericValues = range(1, count($filterValues));
            }

            return [
                'min' => min($numericValues),
                'max' => max($numericValues),
                'step' => $this->calculateStep($numericValues)
            ];
        }

        // Для select/color фильтров возвращаем значения
        return ['values' => $filterValues];
    }

    /**
     * Извлекает числовые значения из строки
     * Обрабатывает форматы: "10", "от 0 до 50", "0-50", "-10-70", etc.
     */
    private function extractNumericValues(string $text): array
    {
        $numbers = [];
        
        // Убираем лишние пробелы и приводим к нижнему регистру
        $text = trim(mb_strtolower($text));
        
        // Паттерн 1: Простые числа (включая отрицательные и дробные)
        if (is_numeric($text)) {
            return [(float) $text];
        }
        
        // Паттерн 2: "от X до Y"
        if (preg_match('/от\s*([-]?\d+(?:[.,]\d+)?)\s*до\s*([-]?\d+(?:[.,]\d+)?)/', $text, $matches)) {
            $min = (float) str_replace(',', '.', $matches[1]);
            $max = (float) str_replace(',', '.', $matches[2]);
            return [$min, $max];
        }
        
        // Паттерн 3: "X-Y" (нужно быть осторожным с отрицательными числами)
        if (preg_match('/^([-]?\d+(?:[.,]\d+)?)\s*[-–—]\s*([-]?\d+(?:[.,]\d+)?)$/', $text, $matches)) {
            $min = (float) str_replace(',', '.', $matches[1]);
            $max = (float) str_replace(',', '.', $matches[2]);
            return [$min, $max];
        }
        
        // Паттерн 4: "X .. Y" или "X...Y"
        if (preg_match('/([-]?\d+(?:[.,]\d+)?)\s*\.{2,3}\s*([-]?\d+(?:[.,]\d+)?)/', $text, $matches)) {
            $min = (float) str_replace(',', '.', $matches[1]);
            $max = (float) str_replace(',', '.', $matches[2]);
            return [$min, $max];
        }
        
        // Паттерн 5: Извлечение всех чисел из строки
        if (preg_match_all('/([-]?\d+(?:[.,]\d+)?)/', $text, $matches)) {
            foreach ($matches[1] as $match) {
                $numbers[] = (float) str_replace(',', '.', $match);
            }
        }
        
        return $numbers;
    }

    private function calculateStep(array $numericValues): float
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

}

final class FilterGenerationResult
{
    public function __construct(
        public readonly Category $category,
        public readonly int $created,
        public readonly bool $skipped,
        public readonly ?string $reason = null,
        public readonly ?int $totalProducts = null,
        public readonly bool $deletedExisting = false
    ) {}
}
