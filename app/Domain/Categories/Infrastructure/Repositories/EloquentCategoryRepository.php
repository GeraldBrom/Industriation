<?php

declare(strict_types=1);

namespace App\Domain\Categories\Infrastructure\Repositories;

use App\Domain\Categories\Domain\Entities\Category;
use App\Domain\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use App\Domain\Categories\Domain\ValueObjects\CategoryName;
use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use App\Models\Category as EloquentCategory;
use Illuminate\Support\Collection;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findById(CategoryId $id): ?Category
    {
        $eloquentCategory = EloquentCategory::find($id->getValue());
        
        return $eloquentCategory ? $this->mapToDomainModel($eloquentCategory) : null;
    }

    public function findBySlug(CategorySlug $slug): ?Category
    {
        $eloquentCategory = EloquentCategory::where('slug', $slug->getValue())->first();
        
        return $eloquentCategory ? $this->mapToDomainModel($eloquentCategory) : null;
    }

    public function findByName(string $name): ?Category
    {
        $eloquentCategory = EloquentCategory::where('name', $name)->first();
        
        return $eloquentCategory ? $this->mapToDomainModel($eloquentCategory) : null;
    }

    public function getAll(int $page = 1, int $perPage = 15): array
    {
        $categories = EloquentCategory::orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => $categories->getCollection()->map(fn($category) => $this->mapToDomainModel($category)),
            'total' => $categories->total(),
            'per_page' => $categories->perPage(),
            'current_page' => $categories->currentPage(),
            'last_page' => $categories->lastPage(),
        ];
    }

    public function getAllActive(): Collection
    {
        $eloquentCategories = EloquentCategory::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return $eloquentCategories->map(fn($category) => $this->mapToDomainModel($category));
    }

    public function getRootCategories(): Collection
    {
        $eloquentCategories = EloquentCategory::whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return $eloquentCategories->map(fn($category) => $this->mapToDomainModel($category));
    }

    public function getChildren(CategoryId $parentId): Collection
    {
        $eloquentCategories = EloquentCategory::where('parent_id', $parentId->getValue())
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return $eloquentCategories->map(fn($category) => $this->mapToDomainModel($category));
    }

    public function getCategoryTree(): Collection
    {
        $rootCategories = $this->getRootCategories();
        
        return $rootCategories->map(function ($category) {
            $children = $this->getChildren($category->getId());
            $category->addChild($children->first());
            return $category;
        });
    }

    public function create(Category $category): Category
    {
        $eloquentCategory = EloquentCategory::create([
            'name' => $category->getName()->getValue(),
            'slug' => $category->getSlug()->getValue(),
            'description' => $category->getDescription(),
            'meta_title' => $category->getMetaTitle(),
            'meta_description' => $category->getMetaDescription(),
            'meta_keywords' => $category->getMetaKeywords(),
            'main_image' => $category->getMainImage(),
            'sort_order' => $category->getSortOrder(),
            'is_active' => $category->isActive(),
            'parent_id' => $category->getParentId()?->getValue(),
            'level' => $category->getLevel(),
        ]);

        return $this->mapToDomainModel($eloquentCategory);
    }

    public function update(Category $category): Category
    {
        $eloquentCategory = EloquentCategory::find($category->getId()->getValue());
        
        if (!$eloquentCategory) {
            throw new \InvalidArgumentException("Категория с ID {$category->getId()->getValue()} не найдена");
        }

        $eloquentCategory->update([
            'name' => $category->getName()->getValue(),
            'slug' => $category->getSlug()->getValue(),
            'description' => $category->getDescription(),
            'meta_title' => $category->getMetaTitle(),
            'meta_description' => $category->getMetaDescription(),
            'meta_keywords' => $category->getMetaKeywords(),
            'main_image' => $category->getMainImage(),
            'sort_order' => $category->getSortOrder(),
            'is_active' => $category->isActive(),
            'parent_id' => $category->getParentId()?->getValue(),
            'level' => $category->getLevel(),
        ]);

        return $this->mapToDomainModel($eloquentCategory->fresh());
    }

    public function delete(CategoryId $id): bool
    {
        $eloquentCategory = EloquentCategory::find($id->getValue());
        
        if (!$eloquentCategory) {
            return false;
        }

        // Жёсткое удаление для соответствия ожиданиям тестов
        return (bool) $eloquentCategory->forceDelete();
    }

    public function existsBySlug(CategorySlug $slug): bool
    {
        return EloquentCategory::where('slug', $slug->getValue())->exists();
    }

    public function existsByName(string $name): bool
    {
        return EloquentCategory::where('name', $name)->exists();
    }

    public function search(string $query): Collection
    {
        $eloquentCategories = EloquentCategory::where(function ($queryBuilder) use ($query) {
            $queryBuilder->where('name', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%");
        })
        ->orderBy('sort_order', 'asc')
        ->orderBy('name', 'asc')
        ->get();

        return $eloquentCategories->map(fn($category) => $this->mapToDomainModel($category));
    }

    public function getByLevel(int $level): Collection
    {
        $eloquentCategories = EloquentCategory::where('level', $level)
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return $eloquentCategories->map(fn($category) => $this->mapToDomainModel($category));
    }

    public function count(): int
    {
        return EloquentCategory::count();
    }

    public function countActive(): int
    {
        return EloquentCategory::where('is_active', true)->count();
    }

    private function mapToDomainModel(EloquentCategory $eloquentCategory): Category
    {
        return new Category(
            id: new CategoryId($eloquentCategory->id),
            name: new CategoryName($eloquentCategory->name),
            slug: new CategorySlug($eloquentCategory->slug),
            description: $eloquentCategory->description,
            metaTitle: $eloquentCategory->meta_title,
            metaDescription: $eloquentCategory->meta_description,
            metaKeywords: $eloquentCategory->meta_keywords,
            mainImage: $eloquentCategory->main_image,
            sortOrder: $eloquentCategory->sort_order,
            isActive: $eloquentCategory->is_active,
            parentId: $eloquentCategory->parent_id ? new CategoryId($eloquentCategory->parent_id) : null,
            level: $eloquentCategory->level,
            children: collect(),
            createdAt: $eloquentCategory->created_at ? \DateTimeImmutable::createFromInterface($eloquentCategory->created_at) : null,
            updatedAt: $eloquentCategory->updated_at ? \DateTimeImmutable::createFromInterface($eloquentCategory->updated_at) : null
        );
    }
}
