<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Models\ProductAttributeFilter;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Сервис для синхронизации фильтров с группами атрибутов
 */
class FilterSyncService
{
    public function __construct(
        private readonly FilterGroupingService $groupingService
    ) {}

    /**
     * Синхронизирует все фильтры с их группами атрибутов
     */
    public function syncAllFilters(): SyncResult
    {
        $result = new SyncResult();

        try {
            DB::transaction(function () use ($result) {
                // 1. Обновляем фильтры, которые не привязаны к группам, но их атрибуты имеют группы
                $result->updated += $this->syncFiltersWithAttributeGroups();

                // 2. Убираем связь с группами у фильтров, чьи атрибуты больше не принадлежат группам
                $result->unlinked += $this->unlinkOrphanedFilters();

                // 3. Создаем недостающие группы для фильтров
                $result->groupsCreated += $this->createMissingGroups();
            });

            $result->success = true;
            
        } catch (\Exception $e) {
            $result->success = false;
            $result->error = $e->getMessage();
            Log::error('Filter sync failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Синхронизирует фильтры конкретной категории
     */
    public function syncCategoryFilters(int $categoryId): SyncResult
    {
        $result = new SyncResult();

        try {
            DB::transaction(function () use ($categoryId, $result) {
                // Обновляем фильтры категории
                $updated = $this->syncFiltersWithAttributeGroupsForCategory($categoryId);
                $result->updated = $updated;

                // Убираем связи с несуществующими группами
                $unlinked = $this->unlinkInvalidGroupsForCategory($categoryId);
                $result->unlinked = $unlinked;
            });

            $result->success = true;
            
        } catch (\Exception $e) {
            $result->success = false;
            $result->error = $e->getMessage();
            Log::error("Filter sync failed for category {$categoryId}: " . $e->getMessage());
        }

        return $result;
    }

    /**
     * Проверяет консистентность связей между фильтрами и группами
     */
    public function validateFilterGroupConsistency(): ValidationResult
    {
        $issues = [];

        // Проверяем фильтры, привязанные к несуществующим группам
        $filtersWithInvalidGroups = DB::table('product_attribute_filters as paf')
            ->leftJoin('product_attribute_groups as pag', 'paf.attribute_group_id', '=', 'pag.id')
            ->whereNotNull('paf.attribute_group_id')
            ->whereNull('pag.id')
            ->select('paf.id', 'paf.name', 'paf.attribute_group_id')
            ->get();

        if ($filtersWithInvalidGroups->count() > 0) {
            $issues[] = [
                'type' => 'invalid_group_reference',
                'count' => $filtersWithInvalidGroups->count(),
                'details' => $filtersWithInvalidGroups->toArray()
            ];
        }

        // Проверяем фильтры без группы, но чьи атрибуты принадлежат группам
        $filtersWithoutGroupButShouldHave = DB::table('product_attribute_filters as paf')
            ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->join('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->whereNull('paf.attribute_group_id')
            ->select('paf.id', 'paf.name', 'pa.group_id', 'pag.name as group_name')
            ->get();

        if ($filtersWithoutGroupButShouldHave->count() > 0) {
            $issues[] = [
                'type' => 'missing_group_link',
                'count' => $filtersWithoutGroupButShouldHave->count(),
                'details' => $filtersWithoutGroupButShouldHave->toArray()
            ];
        }

        // Проверяем фильтры с неправильной группой
        $filtersWithWrongGroup = DB::table('product_attribute_filters as paf')
            ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->whereNotNull('paf.attribute_group_id')
            ->whereNotNull('pa.group_id')
            ->whereColumn('paf.attribute_group_id', '!=', 'pa.group_id')
            ->select('paf.id', 'paf.name', 'paf.attribute_group_id', 'pa.group_id as correct_group_id')
            ->get();

        if ($filtersWithWrongGroup->count() > 0) {
            $issues[] = [
                'type' => 'wrong_group_link',
                'count' => $filtersWithWrongGroup->count(),
                'details' => $filtersWithWrongGroup->toArray()
            ];
        }

        return new ValidationResult(
            isValid: empty($issues),
            issues: $issues,
            totalIssues: array_sum(array_column($issues, 'count'))
        );
    }

    /**
     * Автоматически исправляет найденные проблемы
     */
    public function fixConsistencyIssues(): SyncResult
    {
        $validation = $this->validateFilterGroupConsistency();
        
        if ($validation->isValid) {
            return new SyncResult(success: true);
        }

        return $this->syncAllFilters();
    }

    /**
     * Синхронизирует фильтры с группами атрибутов
     */
    private function syncFiltersWithAttributeGroups(): int
    {
        $updated = 0;

        $filtersToUpdate = DB::table('product_attribute_filters as paf')
            ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->where(function ($query) {
                $query->whereNull('paf.attribute_group_id')
                      ->orWhereColumn('paf.attribute_group_id', '!=', 'pa.group_id');
            })
            ->whereNotNull('pa.group_id')
            ->select('paf.id', 'pa.group_id')
            ->get();

        foreach ($filtersToUpdate as $filterData) {
            ProductAttributeFilter::where('id', $filterData->id)
                ->update(['attribute_group_id' => $filterData->group_id]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Синхронизирует фильтры с группами атрибутов для конкретной категории
     */
    private function syncFiltersWithAttributeGroupsForCategory(int $categoryId): int
    {
        return $this->groupingService->updateFilterGrouping($categoryId);
    }

    /**
     * Убирает связи с группами у фильтров-сирот
     */
    private function unlinkOrphanedFilters(): int
    {
        return ProductAttributeFilter::whereHas('attribute', function ($query) {
                $query->whereNull('group_id');
            })
            ->whereNotNull('attribute_group_id')
            ->update(['attribute_group_id' => null]);
    }

    /**
     * Убирает неверные связи с группами для категории
     */
    private function unlinkInvalidGroupsForCategory(int $categoryId): int
    {
        // Убираем связи с несуществующими группами
        $unlinked = ProductAttributeFilter::where('category_id', $categoryId)
            ->whereNotNull('attribute_group_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                      ->from('product_attribute_groups')
                      ->whereColumn('product_attribute_groups.id', 'product_attribute_filters.attribute_group_id');
            })
            ->update(['attribute_group_id' => null]);

        return $unlinked;
    }

    /**
     * Создает недостающие группы для фильтров
     */
    private function createMissingGroups(): int
    {
        // Пока не реализовано - нужно определить стратегию создания групп
        return 0;
    }
}

/**
 * Результат синхронизации
 */
final class SyncResult
{
    public function __construct(
        public bool $success = false,
        public int $updated = 0,
        public int $unlinked = 0,
        public int $groupsCreated = 0,
        public ?string $error = null
    ) {}
}

/**
 * Результат валидации
 */
final class ValidationResult
{
    public function __construct(
        public readonly bool $isValid,
        public readonly array $issues,
        public readonly int $totalIssues
    ) {}
}
