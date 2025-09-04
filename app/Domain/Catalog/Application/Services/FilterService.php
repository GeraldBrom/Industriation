<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Domain\Repositories\FilterRepositoryInterface;
use App\Domain\Products\Application\Services\FilterCacheService;
use Illuminate\Support\Collection;

class FilterService
{
    public function __construct(
        private FilterRepositoryInterface $filterRepository,
        private FilterCacheService $filterCacheService
    ) {}

    /**
     * Получение всех доступных фильтров
     */
    public function getAvailableFilters(): Collection
    {
        return $this->filterRepository->getAllAvailable();
    }

    /**
     * Получение предгенерированных фильтров для конкретной категории
     */
    public function getFiltersForCategory(int $categoryId): Collection
    {
        // Проверяем существование категории
        $category = \App\Models\Category::find($categoryId);
        if (! $category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        return $this->filterRepository->getForCategory($categoryId);
    }

    /**
     * Получение фильтров для результатов поиска
     */
    public function getFiltersForSearchResults(Collection $products): Collection
    {
        // Анализируем товары и определяем доступные фильтры
        $categoryIds = $products->pluck('categories.*.id')->flatten()->unique();

        $filters = collect();
        foreach ($categoryIds as $categoryId) {
            $categoryFilters = $this->getFiltersForCategory($categoryId);
            $filters = $filters->merge($categoryFilters);
        }

        return $filters->unique('group_name');
    }

    /**
     * Применение предгенерированных фильтров к каталогу
     */
    public function applyCatalogFilters(array $filters, int $categoryId, int $page = 1, int $perPage = 20): array
    {
        // Проверяем существование категории
        $category = \App\Models\Category::find($categoryId);
        if (! $category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        return $this->filterRepository->applyFilters($filters, $categoryId, $page, $perPage);
    }

    /**
     * Получение значений фильтра
     */
    public function getFilterValues(string $filterName, ?int $categoryId = null): Collection
    {
        return $this->filterRepository->getFilterValues($filterName, $categoryId);
    }

    /**
     * Получение диапазона цен для категории
     */
    public function getPriceRangeForCategory(int $categoryId): array
    {
        // TODO: Реализовать через FilterCacheService когда будет готова функциональность фильтров
        // return $this->filterCacheService->getPriceRange($categoryId);

        return [
            'min' => 0,
            'max' => 100000,
        ];
    }
}
