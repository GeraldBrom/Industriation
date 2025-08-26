<?php

namespace App\Services;

use App\Domain\Products\Application\Services\ProductFilterService as DomainProductFilterService;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @deprecated Используйте App\Domain\Products\Application\Services\ProductFilterService
 * Этот класс оставлен для обратной совместимости и будет удален в следующих версиях
 */
class ProductFilterService
{
    public function __construct(
        private DomainProductFilterService $domainProductFilterService
    ) {}

    public function filterProducts(int $categoryId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->domainProductFilterService->filterProducts($categoryId, $filters, $perPage);
    }

    public function getAvailableFilters(int $categoryId, array $appliedFilters = []): array
    {
        return $this->domainProductFilterService->getAvailableFilters($categoryId, $appliedFilters);
    }

    public function getPopularAttributeValues(int $categoryId, int $attributeId, int $limit = 20): array
    {
        return $this->domainProductFilterService->getPopularAttributeValues($categoryId, $attributeId, $limit);
    }

    public function rebuildCategoryFilters(int $categoryId): void
    {
        $this->domainProductFilterService->rebuildCategoryFilters($categoryId);
    }

    public function rebuildMultipleCategoryFilters(array $categoryIds): void
    {
        $this->domainProductFilterService->rebuildMultipleCategoryFilters($categoryIds);
    }

    public function clearCategoryCache(int $categoryId): void
    {
        $this->domainProductFilterService->clearCategoryCache($categoryId);
    }
}
