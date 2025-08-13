<?php

declare(strict_types=1);

namespace App\Domain\Categories\Application\Services;

use App\Domain\Categories\Domain\Entities\Category;
use App\Domain\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use App\Domain\Categories\Domain\ValueObjects\CategoryName;
use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use Illuminate\Support\Collection;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository
    ) {
    }

    /**
     * Получение категории по ID
     */
    public function getCategoryById(int $id): ?Category
    {
        return $this->categoryRepository->findById(new CategoryId($id));
    }

    /**
     * Получение категории по slug
     */
    public function getCategoryBySlug(string $slug): ?Category
    {
        return $this->categoryRepository->findBySlug(new CategorySlug($slug));
    }

    /**
     * Получение категории по названию
     */
    public function getCategoryByName(string $name): ?Category
    {
        return $this->categoryRepository->findByName($name);
    }

    /**
     * Получение всех категорий с пагинацией
     */
    public function getAllCategories(int $page = 1, int $perPage = 15): array
    {
        return $this->categoryRepository->getAll($page, $perPage);
    }

    /**
     * Получение всех активных категорий
     */
    public function getAllActiveCategories(): Collection
    {
        return $this->categoryRepository->getAllActive();
    }

    /**
     * Получение корневых категорий
     */
    public function getRootCategories(): Collection
    {
        return $this->categoryRepository->getRootCategories();
    }

    /**
     * Получение дочерних категорий
     */
    public function getChildrenCategories(int $parentId): Collection
    {
        return $this->categoryRepository->getChildren(new CategoryId($parentId));
    }

    /**
     * Получение дерева категорий
     */
    public function getCategoryTree(): Collection
    {
        return $this->categoryRepository->getCategoryTree();
    }

    /**
     * Создание новой категории
     */
    public function createCategory(
        string $name,
        string $description = '',
        ?string $metaTitle = null,
        ?string $metaDescription = null,
        ?string $metaKeywords = null,
        ?string $mainImage = null,
        int $sortOrder = 0,
        bool $isActive = true,
        ?int $parentId = null
    ): Category {
        // Проверка на существование категории с таким названием
        if ($this->categoryRepository->existsByName($name)) {
            throw new \InvalidArgumentException('Категория с таким названием уже существует');
        }

        // Генерация slug из названия
        $slug = CategorySlug::generateFromName($name);
        
        // Проверка на существование slug
        if ($this->categoryRepository->existsBySlug($slug)) {
            throw new \InvalidArgumentException('Категория с таким slug уже существует');
        }

        // Определение уровня вложенности
        $level = $parentId ? 1 : 0;

        $category = new Category(
            id: new CategoryId(1), // временный валидный ID для VO; реальный присвоится при сохранении/маппинге
            name: new CategoryName($name),
            slug: $slug,
            description: $description,
            metaTitle: $metaTitle,
            metaDescription: $metaDescription,
            metaKeywords: $metaKeywords,
            mainImage: $mainImage,
            sortOrder: $sortOrder,
            isActive: $isActive,
            parentId: $parentId ? new CategoryId($parentId) : null,
            level: $level,
            children: collect()
        );

        return $this->categoryRepository->create($category);
    }

    /**
     * Обновление категории
     */
    public function updateCategory(
        int $id,
        ?string $name = null,
        ?string $description = null,
        ?string $metaTitle = null,
        ?string $metaDescription = null,
        ?string $metaKeywords = null,
        ?string $mainImage = null,
        ?int $sortOrder = null,
        ?bool $isActive = null,
        ?int $parentId = null
    ): ?Category {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        if (!$category) {
            return null;
        }

        if ($name !== null && $name !== $category->getName()->getValue()) {
            // Проверка на существование категории с таким названием
            if ($this->categoryRepository->existsByName($name)) {
                throw new \InvalidArgumentException('Категория с таким названием уже существует');
            }
            $category->changeName(new CategoryName($name));
            
            // Генерация нового slug
            $newSlug = CategorySlug::generateFromName($name);
            if (!$this->categoryRepository->existsBySlug($newSlug)) {
                $category->changeSlug($newSlug);
            }
        }

        if ($description !== null && $description !== $category->getDescription()) {
            $category->changeDescription($description);
        }

        if ($metaTitle !== null && $metaTitle !== $category->getMetaTitle()) {
            $category->changeMetaTitle($metaTitle);
        }

        if ($metaDescription !== null && $metaDescription !== $category->getMetaDescription()) {
            $category->changeMetaDescription($metaDescription);
        }

        if ($metaKeywords !== null && $metaKeywords !== $category->getMetaKeywords()) {
            $category->changeMetaKeywords($metaKeywords);
        }

        if ($mainImage !== null && $mainImage !== $category->getMainImage()) {
            $category->changeMainImage($mainImage);
        }

        if ($sortOrder !== null && $sortOrder !== $category->getSortOrder()) {
            $category->changeSortOrder($sortOrder);
        }

        if ($isActive !== null && $isActive !== $category->isActive()) {
            if ($isActive) {
                $category->activate();
            } else {
                $category->deactivate();
            }
        }

        if ($parentId !== null) {
            $newParentId = $parentId > 0 ? new CategoryId($parentId) : null;
            if (!$category->getParentId() || !$category->getParentId()->equals($newParentId)) {
                $category->setParent($newParentId);
            }
        }

        return $this->categoryRepository->update($category);
    }

    /**
     * Удаление категории
     */
    public function deleteCategory(int $id): bool
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        if (!$category) {
            return false;
        }

        // Проверка на наличие дочерних категорий
        if ($category->hasChildren()) {
            throw new \InvalidArgumentException('Нельзя удалить категорию, у которой есть дочерние категории');
        }

        return $this->categoryRepository->delete(new CategoryId($id));
    }

    /**
     * Поиск категорий
     */
    public function searchCategories(string $query): Collection
    {
        return $this->categoryRepository->search($query);
    }

    /**
     * Получение категорий по уровню
     */
    public function getCategoriesByLevel(int $level): Collection
    {
        return $this->categoryRepository->getByLevel($level);
    }

    /**
     * Получение количества категорий
     */
    public function getCategoriesCount(): int
    {
        return $this->categoryRepository->count();
    }

    /**
     * Получение количества активных категорий
     */
    public function getActiveCategoriesCount(): int
    {
        return $this->categoryRepository->countActive();
    }

    /**
     * Активация категории
     */
    public function activateCategory(int $id): ?Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        if (!$category) {
            return null;
        }

        $category->activate();
        return $this->categoryRepository->update($category);
    }

    /**
     * Деактивация категории
     */
    public function deactivateCategory(int $id): ?Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));
        if (!$category) {
            return null;
        }

        $category->deactivate();
        return $this->categoryRepository->update($category);
    }
}
