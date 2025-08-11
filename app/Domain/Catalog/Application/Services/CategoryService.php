<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository
    ) {}

    public function getCategories(): array
    {
        return $this->categoryRepository->findActive();
    }

    public function getCategoryTree(): array
    {
        return $this->categoryRepository->getTree();
    }

    public function getCategoryById(int $id): ?Category
    {
        return $this->categoryRepository->findById(new CategoryId($id));
    }

    public function getCategoryBySlug(string $slug): ?Category
    {
        return $this->categoryRepository->findBySlug($slug);
    }

    public function getRootCategories(): array
    {
        return $this->categoryRepository->findRootCategories();
    }

    public function getChildCategories(int $categoryId): array
    {
        return $this->categoryRepository->findChildren(new CategoryId($categoryId));
    }

    public function getCategoryPath(int $categoryId): array
    {
        return $this->categoryRepository->getCategoryPath(new CategoryId($categoryId));
    }

    public function createCategory(array $data): Category
    {
        // Создание slug
        $slug = CategorySlug::fromString($data['name']);
        
        // Проверка уникальности slug
        $originalSlug = $slug->getValue();
        $counter = 1;
        while ($this->categoryRepository->existsBySlug($slug->getValue())) {
            $slug = new CategorySlug($originalSlug . '-' . $counter);
            $counter++;
        }

        // Валидация родительской категории
        $parentId = $data['parent_id'] ?? null;
        if ($parentId !== null) {
            $parent = $this->categoryRepository->findById(new CategoryId($parentId));
            if (!$parent) {
                throw new \InvalidArgumentException('Родительская категория не найдена');
            }
        }

        $category = new Category(
            id: new CategoryId(0), // Будет установлен при сохранении
            name: $data['name'],
            slug: $slug,
            description: $data['description'] ?? '',
            parentId: $parentId,
            isActive: $data['is_active'] ?? true,
            sortOrder: $data['sort_order'] ?? 0,
            metaTitle: $data['meta_title'] ?? null,
            metaDescription: $data['meta_description'] ?? null,
            image: $data['image'] ?? null
        );

        $this->categoryRepository->save($category);

        return $category;
    }

    public function updateCategory(int $id, array $data): Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        
        if (!$category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        // Обновление основной информации
        if (isset($data['name']) || isset($data['description'])) {
            $category->updateInfo(
                $data['name'] ?? $category->getName(),
                $data['description'] ?? $category->getDescription(),
                $data['meta_title'] ?? $category->getMetaTitle(),
                $data['meta_description'] ?? $category->getMetaDescription()
            );
        }

        // Обновление родительской категории
        if (isset($data['parent_id'])) {
            $parentId = $data['parent_id'];
            
            // Валидация родительской категории
            if ($parentId !== null) {
                $parent = $this->categoryRepository->findById(new CategoryId($parentId));
                if (!$parent) {
                    throw new \InvalidArgumentException('Родительская категория не найдена');
                }
                
                // Проверка на циклическую ссылку
                if ($this->wouldCreateCycle($id, $parentId)) {
                    throw new \InvalidArgumentException('Нельзя установить категорию как родительскую для своего предка');
                }
            }
            
            $category->setParent($parentId);
        }

        // Статус
        if (isset($data['is_active'])) {
            if ($data['is_active']) {
                $category->activate();
            } else {
                $category->deactivate();
            }
        }

        // Порядок сортировки
        if (isset($data['sort_order'])) {
            $category->updateSortOrder($data['sort_order']);
        }

        // Изображение
        if (isset($data['image'])) {
            $category->setImage($data['image']);
        }

        $this->categoryRepository->save($category);

        return $category;
    }

    public function deleteCategory(int $id): void
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        
        if (!$category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        // Проверяем, есть ли дочерние категории
        $children = $this->categoryRepository->findChildren(new CategoryId($id));
        if (!empty($children)) {
            throw new \InvalidArgumentException('Нельзя удалить категорию, у которой есть дочерние категории');
        }

        // Проверяем, есть ли товары в категории
        if ($category->getProductsCount() > 0) {
            throw new \InvalidArgumentException('Нельзя удалить категорию, в которой есть товары');
        }

        $this->categoryRepository->delete(new CategoryId($id));
    }

    public function updateProductsCount(int $categoryId, int $count): void
    {
        $category = $this->categoryRepository->findById(new CategoryId($categoryId));
        
        if (!$category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        $category->updateProductsCount($count);
        $this->categoryRepository->save($category);
    }

    private function wouldCreateCycle(int $categoryId, int $parentId): bool
    {
        $current = $parentId;
        
        while ($current !== null) {
            if ($current === $categoryId) {
                return true;
            }
            
            $category = $this->categoryRepository->findById(new CategoryId($current));
            if (!$category) {
                break;
            }
            
            $current = $category->getParentId();
        }
        
        return false;
    }
} 