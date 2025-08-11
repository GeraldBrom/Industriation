<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Infrastructure\Repositories;

use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Models\Category as EloquentCategory;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findById(CategoryId $id): ?Category
    {
        $category = EloquentCategory::find($id->getValue());
        
        return $category ? $this->toDomainEntity($category) : null;
    }

    public function findBySlug(string $slug): ?Category
    {
        $category = EloquentCategory::where('slug', $slug)->first();
        
        return $category ? $this->toDomainEntity($category) : null;
    }

    public function findAll(): array
    {
        $categories = EloquentCategory::orderBy('sort_order')->orderBy('name')->get();
        
        return $categories->map(fn($c) => $this->toDomainEntity($c))->toArray();
    }

    public function findActive(): array
    {
        $categories = EloquentCategory::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        
        return $categories->map(fn($c) => $this->toDomainEntity($c))->toArray();
    }

    public function findRootCategories(): array
    {
        $categories = EloquentCategory::active()
            ->root()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        
        return $categories->map(fn($c) => $this->toDomainEntity($c))->toArray();
    }

    public function findByParent(?int $parentId): array
    {
        $query = EloquentCategory::active();
        
        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }
        
        $categories = $query->orderBy('sort_order')->orderBy('name')->get();
        
        return $categories->map(fn($c) => $this->toDomainEntity($c))->toArray();
    }

    public function findChildren(CategoryId $categoryId): array
    {
        $categories = EloquentCategory::active()
            ->where('parent_id', $categoryId->getValue())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        
        return $categories->map(fn($c) => $this->toDomainEntity($c))->toArray();
    }

    public function getTree(): array
    {
        // Получаем все активные категории
        $categories = EloquentCategory::active()
            ->orderBy('level')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Строим дерево
        $tree = [];
        $categoriesById = [];

        // Сначала конвертируем в доменные сущности и индексируем
        foreach ($categories as $category) {
            $domainCategory = $this->toDomainEntity($category);
            $categoriesById[$category->id] = [
                'category' => $domainCategory,
                'children' => []
            ];
        }

        // Строим иерархию
        foreach ($categories as $category) {
            if ($category->parent_id === null) {
                $tree[] = &$categoriesById[$category->id];
            } else {
                if (isset($categoriesById[$category->parent_id])) {
                    $categoriesById[$category->parent_id]['children'][] = &$categoriesById[$category->id];
                }
            }
        }

        return $this->flattenTree($tree);
    }

    public function save(Category $category): void
    {
        $data = [
            'name' => $category->getName(),
            'slug' => $category->getSlug()->getValue(),
            'description' => $category->getDescription(),
            'parent_id' => $category->getParentId(),
            'is_active' => $category->isActive(),
            'sort_order' => $category->getSortOrder(),
            'meta_title' => $category->getMetaTitle(),
            'meta_description' => $category->getMetaDescription(),
            'image' => $category->getImage(),
            'products_count' => $category->getProductsCount(),
        ];

        if ($category->getId()->getValue() === 0) {
            // Создание новой категории
            EloquentCategory::create($data);
        } else {
            // Обновление существующей
            EloquentCategory::where('id', $category->getId()->getValue())->update($data);
        }
    }

    public function delete(CategoryId $id): void
    {
        EloquentCategory::where('id', $id->getValue())->delete();
    }

    public function existsBySlug(string $slug, ?CategoryId $excludeId = null): bool
    {
        $query = EloquentCategory::where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId->getValue());
        }
        
        return $query->exists();
    }

    public function updateProductsCount(CategoryId $id, int $count): void
    {
        EloquentCategory::where('id', $id->getValue())
            ->update(['products_count' => $count]);
    }

    public function getCount(): int
    {
        return EloquentCategory::count();
    }

    public function getCategoryPath(CategoryId $categoryId): array
    {
        $path = [];
        $current = EloquentCategory::find($categoryId->getValue());

        while ($current) {
            array_unshift($path, $this->toDomainEntity($current));
            $current = $current->parent;
        }

        return $path;
    }

    private function toDomainEntity(EloquentCategory $category): Category
    {
        return new Category(
            id: new CategoryId($category->id),
            name: $category->name,
            slug: new CategorySlug($category->slug),
            description: $category->description ?? '',
            parentId: $category->parent_id,
            isActive: $category->is_active,
            sortOrder: $category->sort_order,
            metaTitle: $category->meta_title,
            metaDescription: $category->meta_description,
            image: $category->image,
            productsCount: $category->products_count,
            createdAt: $category->created_at ? $category->created_at->toDateTimeImmutable() : null,
            updatedAt: $category->updated_at ? $category->updated_at->toDateTimeImmutable() : null
        );
    }

    private function flattenTree(array $tree): array
    {
        $result = [];
        
        foreach ($tree as $node) {
            $result[] = $node['category'];
            if (!empty($node['children'])) {
                $result = array_merge($result, $this->flattenTree($node['children']));
            }
        }
        
        return $result;
    }
} 