<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Presentation\Requests\CategoryCreateRequest;
use App\Domain\Catalog\Presentation\Requests\CategoryUpdateRequest;
use App\Domain\Catalog\Presentation\Resources\CategoryResource;
use App\Http\Controllers\Api\BaseController;
use App\Infrastructure\Auth\Services\AuthorizationService;
use App\Infrastructure\Cache\Services\CacheInvalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCategoryController extends BaseController
{
    public function __construct(
        private CategoryService $categoryService,
        Request $request,
        AuthorizationService $authorizationService,
        CacheInvalidationService $cacheInvalidationService
    ) {
        parent::__construct($request, $authorizationService, $cacheInvalidationService);
    }

    /**
     * Получение списка категорий для администрирования
     */
    public function index(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 15);

        $result = $this->categoryService->getAllCategories($page, $perPage);

        return $this->successResponse([
            'categories' => CategoryResource::collection($result['data']),
            'pagination' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ],
        ]);
    }

    /**
     * Получение категории по ID
     */
    public function show(int $id): JsonResponse
    {
        $category = $this->categoryService->getCategoryById($id);

        if (! $category) {
            return $this->notFoundResponse('Категория не найдена');
        }

        return $this->successResponse(new CategoryResource($category));
    }

    /**
     * Создание новой категории
     */
    public function store(CategoryCreateRequest $request): JsonResponse
    {
        if ($resp = $this->checkStaffRole()) {
            return $resp;
        }

        try {
            $category = $this->categoryService->createCategory(
                name: $request->name,
                description: $request->description ?? '',
                metaTitle: $request->meta_title,
                metaDescription: $request->meta_description,
                metaKeywords: $request->meta_keywords,
                mainImage: $request->main_image,
                sortOrder: $request->sort_order ?? 0,
                isActive: $request->is_active ?? true,
                parentId: $request->parent_id
            );
            $this->invalidateCategoriesCache($category->getId()->getValue());

            return $this->createdResponse(new CategoryResource($category));
        } catch (\InvalidArgumentException $e) {
            return $this->validationErrorResponse(['name' => [$e->getMessage()]]);
        }
    }

    /**
     * Обновление категории
     */
    public function update(CategoryUpdateRequest $request, int $id): JsonResponse
    {
        if ($resp = $this->checkStaffRole()) {
            return $resp;
        }

        try {
            $category = $this->categoryService->updateCategory(
                id: $id,
                name: $request->name,
                description: $request->description,
                metaTitle: $request->meta_title,
                metaDescription: $request->meta_description,
                metaKeywords: $request->meta_keywords,
                mainImage: $request->main_image,
                sortOrder: $request->sort_order,
                isActive: $request->is_active,
                parentId: $request->parent_id
            );

            if (! $category) {
                return $this->notFoundResponse('Категория не найдена');
            }

            $this->invalidateCategoriesCache($id);

            return $this->successResponse(new CategoryResource($category));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Удаление категории
     */
    public function destroy(int $id): JsonResponse
    {
        if ($resp = $this->checkStaffRole()) {
            return $resp;
        }

        try {
            $deleted = $this->categoryService->deleteCategory($id);

            if (! $deleted) {
                return $this->notFoundResponse('Категория не найдена');
            }

            $this->invalidateCategoriesCache($id);

            return $this->successResponse(['message' => 'Категория успешно удалена']);
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Активация категории
     */
    public function activate(int $id): JsonResponse
    {
        $category = $this->categoryService->activateCategory($id);

        if (! $category) {
            return $this->notFoundResponse('Категория не найдена');
        }

        return $this->successResponse(new CategoryResource($category));
    }

    /**
     * Деактивация категории
     */
    public function deactivate(int $id): JsonResponse
    {
        $category = $this->categoryService->deactivateCategory($id);

        if (! $category) {
            return $this->notFoundResponse('Категория не найдена');
        }

        return $this->successResponse(new CategoryResource($category));
    }

    /**
     * Получение дерева категорий для администрирования
     */
    public function tree(): JsonResponse
    {
        $categories = $this->categoryService->getCategoryTree();

        return $this->successResponse([
            'categories' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Перемещение категории
     */
    public function move(int $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|integer|exists:categories,id',
            'sort_order' => 'sometimes|integer|min:0',
        ]);

        try {
            $category = $this->categoryService->updateCategory(
                id: $id,
                parentId: $validated['parent_id'] ?? null,
                sortOrder: $validated['sort_order'] ?? null
            );

            if (! $category) {
                return $this->notFoundResponse('Категория не найдена');
            }

            return $this->successResponse(new CategoryResource($category));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Получение статистики категорий
     */
    public function stats(): JsonResponse
    {
        $totalCount = $this->categoryService->getCategoriesCount()['total'] ?? 0;
        $activeCount = $this->categoryService->getCategoriesCount()['active'] ?? 0;

        return $this->successResponse([
            'total_categories' => $totalCount,
            'active_categories' => $activeCount,
            'inactive_categories' => $totalCount - $activeCount,
        ]);
    }

    /**
     * Обновление матрицы атрибутов категории
     */
    public function updateMatrix(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'matrix' => 'required|array',
                'matrix.groups' => 'required|array',
                'matrix.groups.*.sort_order' => 'required|integer',
                'matrix.groups.*.attributes' => 'sometimes|array',
                'matrix.groups.*.attributes.*.type' => 'required|string',
                'matrix.filter_priority' => 'sometimes|array',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Ошибка валидации матрицы атрибутов',
                    'details' => $e->errors(),
                ],
            ], 422);
        }

        try {
            // Используем Eloquent модель для работы с матрицей
            $eloquentCategory = \App\Models\Category::find($id);

            if (! $eloquentCategory) {
                return $this->notFoundResponse('Категория не найдена');
            }

            $eloquentCategory->setAttributeMatrix($validated['matrix']);

            return response()->json([
                'success' => true,
                'message' => 'Матрица атрибутов обновлена',
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Ошибка при обновлении матрицы атрибутов', 500);
        }
    }
}
