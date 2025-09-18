<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryCacheService
{
    private const CACHE_TTL = 86400; // 24 часа - надёжно с крон-джобом
    private const CACHE_KEY_PREFIX = 'categories:';
    private const CHILD_CATEGORIES_LIMIT = 50; // Максимальное количество дочерних категорий для анализа
    private const MAX_DEPTH_LEVEL = 10; // Максимальная глубина поиска дочерних категорий

    /**
     * Получить кэшированное дерево категорий
     */
    public function getCategoriesTree(): array
    {
        return Cache::remember(
            self::CACHE_KEY_PREFIX . 'tree',
            self::CACHE_TTL,
            fn() => $this->buildCategoriesTree()
        );
    }

    /**
     * Получить кэшированный список активных категорий (плоский список)
     */
    public function getActiveCategories(): array
    {
        return Cache::remember(
            self::CACHE_KEY_PREFIX . 'active',
            self::CACHE_TTL,
            fn() => $this->buildActiveCategories()
        );
    }

    /**
     * Получить кэшированные дочерние категории для ID
     */
    public function getChildCategoriesIds(int $categoryId): array
    {
        return Cache::remember(
            self::CACHE_KEY_PREFIX . 'children:' . $categoryId,
            self::CACHE_TTL,
            fn() => $this->buildChildCategoriesIds($categoryId)
        );
    }

    /**
     * Получить кэшированный путь до категории
     */
    public function getCategoryPath(int $categoryId): array
    {
        return Cache::remember(
            self::CACHE_KEY_PREFIX . 'path:' . $categoryId,
            self::CACHE_TTL,
            fn() => $this->buildCategoryPath($categoryId)
        );
    }

    /**
     * Очистить кэш категорий
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_PREFIX . 'tree');
        Cache::forget(self::CACHE_KEY_PREFIX . 'active');
        
        // Очищаем весь кэш, связанный с категориями
        if (Cache::supportsTags()) {
            Cache::tags(['categories'])->flush();
        } else {
            // Для драйверов без поддержки тегов очищаем по ключам
            $this->clearCacheByPrefix(self::CACHE_KEY_PREFIX);
        }
    }

    /**
     * Очистка кэша по префиксу для драйверов без тегов
     */
    private function clearCacheByPrefix(string $prefix): void
    {
        // Список известных ключей для очистки
        $keys = [
            $prefix . 'tree',
            $prefix . 'active',
            // Очищаем кэш дочерних категорий - точные ключи неизвестны,
            // но при необходимости можно добавить логику получения всех ключей
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Построение дерева категорий
     */
    private function buildCategoriesTree(): array
    {
        $categories = Category::active()
            ->select(['id', 'name', 'slug', 'parent_id', 'sort_order'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $this->buildTree($categories->toArray());
    }

    /**
     * Построение списка активных категорий
     */
    private function buildActiveCategories(): array
    {
        return Category::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    /**
     * Построение списка ID дочерних категорий с ограничением
     * ОПТИМИЗИРОВАНО: ограничиваем до 5 дочерних категорий для производительности
     */
    private function buildChildCategoriesIds(int $categoryId): array
    {
        // Используем CTE для получения дочерних категорий с ограничением
        $categories = \DB::select('
            WITH RECURSIVE category_tree AS (
                SELECT id, parent_id, 1 as level
                FROM categories
                WHERE id = ? AND is_active = 1

                UNION ALL

                SELECT c.id, c.parent_id, ct.level + 1
                FROM categories c
                INNER JOIN category_tree ct ON c.parent_id = ct.id
                WHERE c.is_active = 1 AND ct.level < ?
            )
            SELECT id FROM category_tree WHERE id != ?
            ORDER BY level, id
            LIMIT ?
        ', [$categoryId, self::MAX_DEPTH_LEVEL, $categoryId, self::CHILD_CATEGORIES_LIMIT]);

        return array_map(fn($cat) => (int) $cat->id, $categories);
    }

    /**
     * Построение пути до категории
     */
    private function buildCategoryPath(int $categoryId): array
    {
        $path = [];
        $currentId = $categoryId;

        while ($currentId) {
            $category = Category::select(['id', 'name', 'slug', 'parent_id'])
                ->where('id', $currentId)
                ->first();

            if (!$category) {
                break;
            }

            array_unshift($path, [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ]);

            $currentId = $category->parent_id;
        }

        return $path;
    }

    /**
     * Построение дерева из плоского массива категорий
     */
    private function buildTree(array $categories, ?int $parentId = null): array
    {
        $tree = [];

        foreach ($categories as $category) {
            if ($category['parent_id'] == $parentId) {
                $children = $this->buildTree($categories, $category['id']);
                if (!empty($children)) {
                    $category['children'] = $children;
                }
                $tree[] = $category;
            }
        }

        return $tree;
    }

    /**
     * Инвалидация кэша при изменении категорий
     */
    public function invalidateCategoryCache(int $categoryId): void
    {
        // Очищаем кэш дочерних категорий
        Cache::forget(self::CACHE_KEY_PREFIX . 'children:' . $categoryId);

        // Очищаем кэш пути для этой категории
        Cache::forget(self::CACHE_KEY_PREFIX . 'path:' . $categoryId);

        // Очищаем общее дерево и список активных категорий
        Cache::forget(self::CACHE_KEY_PREFIX . 'tree');
        Cache::forget(self::CACHE_KEY_PREFIX . 'active');

        // Нужно также очистить кэш для всех родительских категорий
        $category = Category::find($categoryId);
        if ($category && $category->parent_id) {
            $this->invalidateCategoryCache($category->parent_id);
        }
    }

    /**
     * Получить статистику ограничений дочерних категорий
     */
    public function getCategoryLimitsInfo(): array
    {
        return [
            'child_categories_limit' => self::CHILD_CATEGORIES_LIMIT,
            'max_depth_level' => self::MAX_DEPTH_LEVEL,
            'cache_key_prefix' => self::CACHE_KEY_PREFIX,
            'cache_ttl_hours' => self::CACHE_TTL / 3600,
        ];
    }

    /**
     * Получить дочерние категории с подробной информацией для анализа
     */
    public function getChildCategoriesInfo(int $categoryId): array
    {
        $startTime = microtime(true);

        $childIds = $this->getChildCategoriesIds($categoryId);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'parent_category_id' => $categoryId,
            'child_categories_count' => count($childIds),
            'child_category_ids' => $childIds,
            'limited_by_max_count' => count($childIds) >= self::CHILD_CATEGORIES_LIMIT,
            'query_duration_ms' => $duration,
            'limits' => $this->getCategoryLimitsInfo()
        ];
    }
}
