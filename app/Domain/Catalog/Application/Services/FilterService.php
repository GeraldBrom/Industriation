<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Domain\Repositories\FilterRepositoryInterface;
use App\Services\ProductFilterService;
use Illuminate\Support\Collection;

class FilterService
{
    public function __construct(
        private FilterRepositoryInterface $filterRepository,
        private ProductFilterService $productFilterService
    ) {}

    /**
     * Получение всех доступных фильтров
     */
    public function getAvailableFilters(): Collection
    {
        return $this->filterRepository->getAllAvailable();
    }

    /**
     * Получение фильтров для конкретной категории
     */
    public function getFiltersForCategory(int $categoryId): Collection
    {
        // Проверяем существование категории
        $category = \App\Models\Category::find($categoryId);
        if (!$category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        // Получаем фильтруемые атрибуты категории
        $filterableAttributes = $category->getAttributeGroups();
        $filters = collect();

        foreach ($filterableAttributes as $groupName => $group) {
            if (($group['is_filterable'] ?? false) && $groupName !== 'Шапка') {
                $filters->push([
                    'group_name' => $groupName,
                    'sort_order' => $group['sort_order'] ?? 0,
                    'attributes' => $group['attributes'] ?? []
                ]);
            }
        }

        return $filters->sortBy('sort_order');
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
     * Применение фильтров
     */
    public function applyFilters(array $filters, ?int $categoryId = null, int $page = 1, int $perPage = 20): array
    {
        if ($categoryId) {
            // Используем существующий ProductFilterService для фильтрации по категории
            $products = $this->productFilterService->filterProducts($categoryId, $filters, $perPage);
            
            return [
                'products' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total()
                ],
                'applied_filters' => $filters,
                'available_filters' => $this->getFiltersForCategory($categoryId)
            ];
        }

        // Общая фильтрация без привязки к категории
        return $this->filterRepository->applyFilters($filters, $page, $perPage);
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
        // Заглушка - в реальном проекте интегрировать с ProductFilterService
        // return $this->productFilterService->getPriceRange($categoryId);
        
        return [
            'min' => 0,
            'max' => 100000
        ];
    }
}
