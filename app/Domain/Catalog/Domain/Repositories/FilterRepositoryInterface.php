<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Domain\Repositories;

use Illuminate\Support\Collection;

interface FilterRepositoryInterface
{
    /**
     * Получение всех доступных фильтров
     */
    public function getAllAvailable(): Collection;

    /**
     * Получение фильтров для категории
     */
    public function getForCategory(int $categoryId): Collection;

    /**
     * Применение предгенерированных фильтров к каталогу
     */
    public function applyFilters(array $filters, int $categoryId, int $page = 1, int $perPage = 20): array;

    /**
     * Получение значений фильтра
     */
    public function getFilterValues(string $filterName, ?int $categoryId = null): Collection;

    /**
     * Получение диапазона значений для числового фильтра
     */
    public function getNumericRange(string $filterName, ?int $categoryId = null): array;
}
