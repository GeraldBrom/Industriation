<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\FilterService;
use App\Domain\Catalog\Presentation\Requests\CatalogFilterRequest;
use App\Domain\Catalog\Presentation\Resources\FilterResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class FilterController extends Controller
{
    public function __construct(
        private FilterService $filterService
    ) {}

    /**
     * Получение всех доступных фильтров
     */
    public function available(): JsonResponse
    {
        $filters = $this->filterService->getAvailableFilters();

        return response()->json([
            'success' => true,
            'data' => FilterResource::collection($filters),
        ]);
    }

    /**
     * Получение фильтров для конкретной категории
     */
    public function forCategory(int $categoryId): JsonResponse
    {
        try {
            $filters = $this->filterService->getFiltersForCategory($categoryId);

            return response()->json([
                'success' => true,
                'data' => [
                    'category_id' => $categoryId,
                    'filters' => FilterResource::collection($filters),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Применение фильтров и получение результатов
     */
    public function apply(CatalogFilterRequest $request): JsonResponse
    {
        $results = $this->filterService->applyFilters(
            filters: $request->validated('filters', []),
            categoryId: $request->validated('category_id'),
            page: $request->validated('page', 1),
            perPage: $request->validated('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $results['products'],
                'pagination' => $results['pagination'],
                'applied_filters' => $results['applied_filters'],
                'available_filters' => FilterResource::collection($results['available_filters']),
            ],
        ]);
    }
}
