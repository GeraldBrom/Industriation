<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Controllers;

use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Domain\Products\Presentation\Resources\ProductResource;
use App\Domain\Products\Presentation\Resources\ProductDetailResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService
    ) {}

    /**
     * Получение списка товаров с фильтрацией
     */
    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->getProducts(
            categoryId: $request->get('category_id'),
            search: $request->get('search'),
            minPrice: $request->get('min_price') ? (float) $request->get('min_price') : null,
            maxPrice: $request->get('max_price') ? (float) $request->get('max_price') : null,
            inStock: $request->get('in_stock') !== null ? (bool) $request->get('in_stock') : null,
            sort: $request->get('sort', 'name'),
            page: (int) $request->get('page', 1),
            perPage: (int) $request->get('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'products' => ProductResource::collection($products->items()),
                'pagination' => [
                    'total' => $products->total(),
                    'per_page' => $products->perPage(),
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                ]
            ]
        ]);
    }

    /**
     * Получение детальной информации о товаре
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productService->getProductById($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Товар не найден'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ProductDetailResource($product)
        ]);
    }

    /**
     * Создание нового товара (админ/менеджер)
     */
    public function store(ProductCreateRequest $request): JsonResponse
    {
        try {
            $product = $this->productService->createProduct($request->validated());

            return response()->json([
                'success' => true,
                'data' => new ProductDetailResource($product)
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Обновление товара (админ/менеджер)
     */
    public function update(ProductUpdateRequest $request, int $id): JsonResponse
    {
        try {
            $product = $this->productService->updateProduct($id, $request->validated());

            return response()->json([
                'success' => true,
                'data' => new ProductDetailResource($product)
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Удаление товара (админ/менеджер)
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->productService->deleteProduct($id);

            return response()->json([
                'success' => true,
                'message' => 'Товар успешно удален'
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Получение рекомендуемых товаров
     */
    public function featured(): JsonResponse
    {
        $products = $this->productService->getFeaturedProducts();

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products)
        ]);
    }

    /**
     * Получение товаров по категории
     */
    public function byCategory(int $categoryId): JsonResponse
    {
        $products = $this->productService->getProductsByCategory($categoryId);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products)
        ]);
    }

    /**
     * Получение похожих товаров
     */
    public function related(int $id): JsonResponse
    {
        $products = $this->productService->getRelatedProducts($id);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products)
        ]);
    }

    /**
     * Обновление остатков товара
     */
    public function updateStock(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:0'
        ]);

        try {
            $this->productService->updateStock($id, $request->get('quantity'));

            return response()->json([
                'success' => true,
                'message' => 'Остатки товара обновлены'
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
} 