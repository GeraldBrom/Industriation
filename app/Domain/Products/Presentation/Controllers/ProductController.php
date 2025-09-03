<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Controllers;

use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Presentation\Requests\ProductCompareRequest;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Domain\Products\Presentation\Resources\ProductCompareResource;
use App\Domain\Products\Presentation\Resources\ProductDetailResource;
use App\Domain\Products\Presentation\Resources\ProductResource;
use App\Http\Controllers\Api\BaseController;
use App\Infrastructure\Auth\Services\AuthorizationService;
use App\Infrastructure\Cache\Services\CacheInvalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseController
{
    public function __construct(
        private readonly ProductService $productService,
        Request $request,
        AuthorizationService $authorizationService,
        CacheInvalidationService $cacheInvalidationService
    ) {
        parent::__construct($request, $authorizationService, $cacheInvalidationService);
    }

    /**
     * Получить список товаров
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'category_id', 'manufacturer_id', 'search',
            'min_price', 'max_price', 'in_stock', 'sort',
        ]);

        $products = $this->productService->getProducts($filters, 15);

        return $this->successResponse([
            'products' => ProductResource::collection($products->items()),
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    /**
     * Получить товар по ID
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productService->getProductWithRelations($id);

        if (! $product) {
            return $this->errorResponse('Товар не найден', 404);
        }

        return $this->successResponse(new ProductDetailResource($product));
    }

    /**
     * Создать новый товар
     */
    public function store(ProductCreateRequest $request): JsonResponse
    {
        // Авторизация уже проверена в ProductCreateRequest::authorize()
        $product = $this->productService->createProduct($request);
        $productId = method_exists($product, 'getId') ? $product->getId()->getValue() : $product->id;
        $this->invalidateProductsCache($productId);

        return $this->createdResponse(new ProductDetailResource($product));
    }

    /**
     * Обновить товар
     */
    public function update(ProductUpdateRequest $request, int $id): JsonResponse
    {
        // Авторизация уже проверена в ProductUpdateRequest::authorize()
        $product = $this->productService->updateProduct($id, $request);

        if (! $product) {
            return $this->errorResponse('Товар не найден', 404);
        }

        $this->invalidateProductsCache($id);

        return $this->successResponse(new ProductDetailResource($product));
    }

    /**
     * Удалить товар
     */
    public function destroy(int $id): JsonResponse
    {
        if ($resp = $this->checkMutationAccess()) {
            return $resp;
        }

        $deleted = $this->productService->deleteProduct($id);

        if (! $deleted) {
            return $this->errorResponse('Товар не найден', 404);
        }

        $this->invalidateProductsCache($id);

        return $this->noContentResponse();
    }

    /**
     * Получить рекомендуемые товары
     */
    public function featured(): JsonResponse
    {
        $products = $this->productService->getFeaturedProducts(10);

        return $this->successResponse(ProductResource::collection($products));
    }

    /**
     * Поиск товаров
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $filters = $request->only(['category_id', 'min_price', 'max_price']);

        if (empty($query)) {
            return $this->errorResponse('Поисковый запрос не может быть пустым', 400);
        }

        $products = $this->productService->searchProducts($query, $filters, 15);

        return $this->successResponse([
            'products' => ProductResource::collection($products->items()),
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    /**
     * Обновить остатки товара
     */
    public function updateStock(Request $request, int $id): JsonResponse
    {
        if ($resp = $this->checkMutationAccess()) {
            return $resp;
        }

        $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $product = $this->productService->getProduct($id);

        if (! $product) {
            return $this->errorResponse('Товар не найден', 404);
        }

        $product->quantity = $request->get('quantity');
        $product->save();

        $this->invalidateProductsCache($id);

        return $this->successResponse([
            'success' => true,
            'message' => 'Остатки товара обновлены',
        ]);
    }

    /**
     * Получить товары по категории
     */
    public function byCategory(int $categoryId): JsonResponse
    {
        $products = $this->productService->getProductsByCategory($categoryId, 15);

        return $this->successResponse([
            'products' => ProductResource::collection($products->items()),
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    /**
     * Получить связанные товары
     */
    public function related(int $productId): JsonResponse
    {
        $product = $this->productService->getProduct($productId);

        if (! $product) {
            return $this->errorResponse('Товар не найден', 404);
        }

        $relatedProducts = $this->productService->getRelatedProducts($productId, 10);

        return $this->successResponse(ProductResource::collection($relatedProducts));
    }

    /**
     * Получить сопутствующие товары с пагинацией
     */
    public function accessories(Request $request, int $id): JsonResponse
    {
        $product = $this->productService->getProduct($id);

        if (! $product) {
            return $this->errorResponse('Товар не найден', 404);
        }

        $perPage = $request->get('per_page', 9);
        $page = $request->get('page', 1);
        $groupId = $request->get('group_id'); // Опциональная фильтрация по группе

        // Валидация параметров
        if ($perPage > 100) {
            $perPage = 100;
        }
        if ($perPage < 1) {
            $perPage = 9;
        }

        $accessories = $this->productService->getProductAccessories($id, $perPage, $page, $groupId);

        return $this->successResponse($accessories);
    }

    /**
     * Сравнить товары
     */
    public function compare(ProductCompareRequest $request): JsonResponse
    {
        $productIds = $request->getProductIds();
        
        $compareData = $this->productService->compareProducts($productIds);

        if (empty($compareData['categories'])) {
            return $this->errorResponse('Товары для сравнения не найдены', 404);
        }

        return $this->successResponse(new ProductCompareResource($compareData));
    }
}
