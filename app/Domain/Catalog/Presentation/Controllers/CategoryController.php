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
        $categories = $this->categoryService->getCategories();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Получение полного дерева категорий
     */
    public function tree(): JsonResponse
    {
        $tree = $this->categoryService->getCategoryTree();
        $formattedTree = $this->formatTreeWithResources($tree);

        return response()->json([
            'success' => true,
            'data' => $formattedTree,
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
                'message' => 'Категория не найдена',
            ], 404);
        }

        // For tests and matrix support, try Eloquent model first
        $eloquentCategory = EloquentCategory::find($id);
        if ($eloquentCategory) {
            return response()->json([
                'success' => true,
                'data' => new CategoryResource($eloquentCategory),
            ]);
        }

        try {
            // Fallback to domain service
            $category = $this->categoryService->getCategoryById($id);

            if (! $category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new CategoryResource($category),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена',
            ], 404);
        }
    }

    /**
     * Получение информации о категории по slug
     */
    public function showBySlug(string $slug): JsonResponse
    {
        $category = $this->categoryService->getCategoryBySlug($slug);

        if (! $category) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category),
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
            'data' => CategoryResource::collection($categories),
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
            'data' => CategoryResource::collection($categories),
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
                'data' => CategoryResource::collection($path),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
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
            'data' => CategoryResource::collection($categories),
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
            'data' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Поиск категорий
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('query');

        if (! $query) {
            return response()->json([
                'success' => false,
                'message' => 'Параметр query обязателен',
            ], 400);
        }

        $categories = $this->categoryService->searchCategories($query);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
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
            'data' => $stats,
        ]);
    }

    /**
     * Получение матрицы атрибутов категории
     */
    public function matrix(int $id): JsonResponse
    {
        try {
            $category = EloquentCategory::find($id);

            if (! $category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена',
                ], 404);
            }

            return response()->json([
                'data' => [
                    'category_id' => $category->id,
                    'category_name' => $category->name,
                    'matrix' => $category->getAttributeMatrix(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена',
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

            if (! $category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Категория не найдена',
                ], 404);
            }

            $groups = $category->getAttributeGroups();
            $filterableGroups = [];

            foreach ($groups as $groupName => $group) {
                if (($group['is_filterable'] ?? false) && $groupName !== 'Шапка') {
                    $filterableGroups[] = [
                        'name' => $groupName,
                        'sort_order' => $group['sort_order'] ?? 0,
                        'attributes' => $group['attributes'] ?? [],
                    ];
                }
            }

            return response()->json([
                'data' => [
                    'category_id' => $category->id,
                    'filterable_groups' => $filterableGroups,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Категория не найдена',
            ], 404);
        }
    }

    /**
     * Форматирование дерева категорий с использованием ресурсов
     */
    private function formatTreeWithResources(array $tree): array
    {
        $result = [];

        foreach ($tree as $node) {
            // Создаем объект Eloquent модели из массива данных для CategoryResource
            $categoryModel = new \App\Models\Category();
            $categoryModel->id = $node['id'];
            $categoryModel->name = $node['name'];
            $categoryModel->slug = $node['slug'];
            $categoryModel->parent_id = $node['parent_id'];
            $categoryModel->sort_order = $node['sort_order'];
            $categoryModel->exists = true; // Указываем, что это существующая запись
            
            $formattedNode = [
                'category' => new CategoryResource($categoryModel),
                'children' => [],
            ];

            if (! empty($node['children'])) {
                $formattedNode['children'] = $this->formatTreeWithResources($node['children']);
            }

            $result[] = $formattedNode;
        }

        return $result;
    }
}
