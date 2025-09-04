<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\CatalogService;
use App\Domain\Catalog\Presentation\Requests\CatalogFilterRequest;
use App\Domain\Catalog\Presentation\Requests\SearchRequest;
use App\Domain\Catalog\Presentation\Resources\CatalogResource;
use App\Domain\Catalog\Presentation\Resources\ProductResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function __construct(
        private CatalogService $catalogService
    ) {}

    /**
     * Главная страница каталога
     */
    public function index(): JsonResponse
    {
        $catalog = $this->catalogService->getCatalogOverview();

        return response()->json([
            'success' => true,
            'data' => new CatalogResource($catalog),
        ]);
    }

    /**
     * Поиск по каталогу
     */
    public function search(SearchRequest $request): JsonResponse
    {
        $results = $this->catalogService->search(
            query: $request->validated('query'),
            filters: $request->validated('filters', []),
            page: $request->validated('page', 1),
            perPage: $request->validated('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'results' => $results['items'],
                'pagination' => $results['pagination'],
                'filters' => $results['available_filters'],
            ],
        ]);
    }

    /**
     * Получение товаров с фильтрами
     */
    public function products(CatalogFilterRequest $request): JsonResponse
    {
        $products = $this->catalogService->getProducts(
            filters: $request->validated('filters', []),
            sortBy: $request->validated('sort_by', 'name'),
            sortOrder: $request->validated('sort_order', 'asc'),
            page: $request->validated('page', 1),
            perPage: $request->validated('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'products' => ProductResource::collection($products['data']),
                'pagination' => $products['pagination'],
                'filters' => $products['available_filters'],
            ],
        ]);
    }

    /**
     * Товары по категории
     */
    public function productsByCategory(int $categoryId, CatalogFilterRequest $request): JsonResponse
    {
        $products = $this->catalogService->getProductsByCategory(
            categoryId: $categoryId,
            filters: $request->validated('filters', []),
            sortBy: $request->validated('sort_by', 'name'),
            sortOrder: $request->validated('sort_order', 'asc'),
            page: $request->validated('page', 1),
            perPage: $request->validated('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'category' => $products['category'],
                'products' => ProductResource::collection($products['data']),
                'pagination' => $products['pagination'],
                'filters' => $products['available_filters'],
            ],
        ]);
    }

    /**
     * Рекомендуемые товары
     */
    public function featuredProducts(): JsonResponse
    {
        $products = $this->catalogService->getFeaturedProducts();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
        ]);
    }

    /**
     * Поиск товаров
     */
    public function searchProducts(SearchRequest $request): JsonResponse
    {
        $products = $this->catalogService->searchProducts(
            query: $request->validated('query'),
            categoryId: $request->validated('category_id'),
            filters: $request->validated('filters', []),
            page: $request->validated('page', 1),
            perPage: $request->validated('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'products' => ProductResource::collection($products['data']),
                'pagination' => $products['pagination'],
                'suggestions' => $products['suggestions'] ?? [],
            ],
        ]);
    }

    /**
     * Детали товара по ID (оставляем для обратной совместимости)
     */
    public function productDetails(int $id): JsonResponse
    {
        $product = $this->catalogService->getProductDetails($id);

        if (! $product) {
            return response()->json([
                'success' => false,
                'message' => 'Товар не найден',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
        ]);
    }

    /**
     * Детали товара по slug
     */
    public function productDetailsBySlug(string $slug): JsonResponse
    {
        $product = $this->catalogService->getProductDetailsBySlug($slug);

        if (! $product) {
            return response()->json([
                'success' => false,
                'message' => 'Товар не найден',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
        ]);
    }

    /**
     * Похожие товары
     */
    public function relatedProducts(int $id): JsonResponse
    {
        $products = $this->catalogService->getRelatedProducts($id);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
        ]);
    }
}
