<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Presentation\Resources\CategoryResource;
use App\Http\Controllers\Controller;
use App\Models\Category as EloquentCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private CategoryService $categoryService
    ) {}

    /**
     * Получение дерева категорий (публичный)
     */
    public function index(): JsonResponse
    {
        $categories = $this->categoryService->getCategoryTree();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

        /**
     * Получение информации о категории по ID
     */
    public function show(int $id): JsonResponse
    {
        // Проверяем, что ID валидный
        if ($id <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }

        // For tests and matrix support, try Eloquent model first
        $eloquentCategory = EloquentCategory::find($id);
        if ($eloquentCategory) {
            return response()->json([
                'success' => true,
                'data' => new CategoryResource($eloquentCategory)
            ]);
        }

        try {
            // Fallback to domain service
            $category = $this->categoryService->getCategoryById($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new CategoryResource($category)
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }
    }

    /**
     * Получение информации о категории по slug
     */
    public function showBySlug(string $slug): JsonResponse
    {
        $category = $this->categoryService->getCategoryBySlug($slug);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category)
        ]);
    }

    /**
     * Получение корневых категорий
     */
    public function roots(): JsonResponse
    {
        $categories = $this->categoryService->getRootCategories();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

    /**
     * Получение дочерних категорий
     */
    public function children(int $id): JsonResponse
    {
        $categories = $this->categoryService->getChildCategories($id);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

    /**
     * Получение пути до категории (хлебные крошки)
     */
    public function breadcrumbs(int $id): JsonResponse
    {
        try {
            $path = $this->categoryService->getCategoryPath($id);

            return response()->json([
                'success' => true,
                'data' => CategoryResource::collection($path)
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Получение активных категорий
     */
    public function active(): JsonResponse
    {
        $categories = $this->categoryService->getActiveCategories();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

    /**
     * Получение корневых категорий (алиас для roots)
     */
    public function root(): JsonResponse
    {
        return $this->roots();
    }

    /**
     * Получение категорий по уровню
     */
    public function byLevel(Request $request): JsonResponse
    {
        $level = (int) $request->get('level', 0);
        $categories = $this->categoryService->getCategoriesByLevel($level);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

    /**
     * Поиск категорий
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('query');
        
        if (!$query) {
            return response()->json([
                'success' => false,
                'message' => 'Параметр query обязателен'
            ], 400);
        }

        $categories = $this->categoryService->searchCategories($query);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)
        ]);
    }

    /**
     * Получение статистики категорий
     */
    public function stats(): JsonResponse
    {
        $stats = $this->categoryService->getCategoriesCount();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Создание новой категории
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'slug' => 'required|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer|min:0'
        ]);

        $category = $this->categoryService->createCategory($validated);

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category)
        ], 201);
    }

    /**
     * Обновление категории
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer|min:0'
        ]);

        $category = $this->categoryService->updateCategory($id, $validated);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category)
        ]);
    }

    /**
     * Удаление категории
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->categoryService->deleteCategory($id);
            
            return response()->json([
                'success' => true,
                'message' => 'Категория успешно удалена'
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Активация категории
     */
    public function activate(int $id): JsonResponse
    {
        $category = $this->categoryService->activateCategory($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category)
        ]);
    }

    /**
     * Деактивация категории
     */
    public function deactivate(int $id): JsonResponse
    {
        $category = $this->categoryService->deactivateCategory($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category)
        ]);
    }

    /**
     * Получение матрицы атрибутов категории
     */
    public function matrix(int $id): JsonResponse
    {
        try {
            $category = EloquentCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ], 404);
            }

            return response()->json([
                'data' => [
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'matrix' => $category->getAttributeMatrix()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }
    }

    /**
     * Получение фильтруемых атрибутов категории
     */
    public function filterableAttributes(int $id): JsonResponse
    {
        try {
            $category = EloquentCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ], 404);
            }

            $groups = $category->getAttributeGroups();
            $filterableGroups = [];

            foreach ($groups as $groupName => $group) {
                if (($group['is_filterable'] ?? false) && $groupName !== 'Шапка') {
                    $filterableGroups[] = [
                        'name' => $groupName,
                        'sort_order' => $group['sort_order'] ?? 0,
                        'attributes' => $group['attributes'] ?? []
                    ];
                }
            }

            return response()->json([
                'data' => [
                    'category_id' => $category->id,
                    'filterable_groups' => $filterableGroups
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }
    }

    /**
     * Обновление матрицы атрибутов категории
     */
    public function updateMatrix(Request $request, int $id): JsonResponse
    {
        try {
            $category = EloquentCategory::find($id);

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ], 404);
            }

            $validated = $request->validate([
                'matrix' => 'required|array',
                'matrix.groups' => 'required|array',
                'matrix.filter_priority' => 'sometimes|array',
            ]);

            // Validate each group structure
            foreach ($validated['matrix']['groups'] as $groupName => $group) {
                if (!isset($group['sort_order']) || !is_numeric($group['sort_order'])) {
                    return response()->json([
                        'error' => [
                            'code' => 'validation_failed',
                            'message' => 'Validation failed',
                            'details' => "Group '{$groupName}' must have a valid sort_order"
                        ]
                    ], 422);
                }

                if (isset($group['attributes'])) {
                    foreach ($group['attributes'] as $attrName => $attr) {
                        if (!isset($attr['type'])) {
                            return response()->json([
                                'error' => [
                                    'code' => 'validation_failed',
                                    'message' => 'Validation failed',
                                    'details' => "Attribute '{$attrName}' must have a type"
                                ]
                            ], 422);
                        }
                    }
                }
            }

            $category->setAttributeMatrix($validated['matrix']);

            return response()->json([
                'success' => true,
                'message' => 'Матрица атрибутов обновлена'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена'
            ], 404);
        }
    }
} 