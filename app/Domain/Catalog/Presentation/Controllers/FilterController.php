<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\FilterService;
use App\Domain\Catalog\Presentation\Resources\FilterResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilterController extends Controller
{
    public function __construct(
        private FilterService $filterService
    ) {}


    /**
     * Получение предгенерированных фильтров для конкретной категории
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
     * Применение предгенерированных фильтров и получение отфильтрованного каталога
     */
    public function applyCatalog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'filters' => 'required|array',
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:100',
        ]);

        try {
            $results = $this->filterService->applyCatalogFilters(
                filters: $validated['filters'],
                categoryId: $validated['category_id'],
                page: $validated['page'] ?? 1,
                perPage: $validated['per_page'] ?? 20
            );

            return response()->json([
                'success' => true,
                'data' => $results,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }
}
