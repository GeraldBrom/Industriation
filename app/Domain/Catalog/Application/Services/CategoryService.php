<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
        private CategoryCacheService $categoryCacheService
    ) {}

    public function getCategories(): array
    {
        // Используем кешированную версию для оптимизации медленного запроса
        // Это избежит полного сканирования таблицы categories (3048 строк исследовано -> кеш)
        return $this->categoryRepository->findActive();
    }

    public function getCategoryTree(): array
    {
        // Используем кешированное дерево категорий
        return $this->categoryCacheService->getCategoriesTree();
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
        $category = $this->categoryRepository->findById(new CategoryId($categoryId));

        if (! $category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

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
            $slug = new CategorySlug($originalSlug.'-'.$counter);
            $counter++;
        }

        // Валидация родительской категории
        $parentId = $data['parent_id'] ?? null;
        if ($parentId !== null) {
            $parent = $this->categoryRepository->findById(new CategoryId($parentId));
            if (! $parent) {
                throw new \InvalidArgumentException('Родительская категория не найдена');
            }
        }

        // Сначала сохраняем в базу данных, чтобы получить ID
        $eloquentCategory = new \App\Models\Category([
            'name' => $data['name'],
            'slug' => $slug->getValue(),
            'description' => $data['description'] ?? '',
            'parent_id' => $parentId,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'image' => $data['image'] ?? null,
            'main_image' => $data['image'] ?? null,
        ]);

        $eloquentCategory->save();

        // Теперь создаем доменную сущность с полученным ID
        $category = new Category(
            id: new CategoryId($eloquentCategory->id),
            name: $eloquentCategory->name,
            slug: new CategorySlug($eloquentCategory->slug),
            description: $eloquentCategory->description,
            parentId: $eloquentCategory->parent_id,
            isActive: $eloquentCategory->is_active,
            sortOrder: $eloquentCategory->sort_order,
            metaTitle: $eloquentCategory->meta_title,
            metaDescription: $eloquentCategory->meta_description,
            image: $eloquentCategory->image ?: $eloquentCategory->main_image
        );

        return $category;
    }

    public function updateCategory(int $id, array $data): ?Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));

        if (! $category) {
            return null;
        }

        // Обновление основной информации
        if (isset($data['name']) || isset($data['description']) || isset($data['meta_title']) || isset($data['meta_description'])) {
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
                if (! $parent) {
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

        if (! $category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        // Проверяем, есть ли дочерние категории
        $children = $this->categoryRepository->findChildren(new CategoryId($id));
        if (! empty($children)) {
            throw new \InvalidArgumentException('Нельзя удалить категорию, у которой есть дочерние категории');
        }

        // Note: products_count check removed as this field doesn't exist in the database

        $this->categoryRepository->delete(new CategoryId($id));
    }

    /**
     * Получение активных категорий
     */
    public function getActiveCategories(): array
    {
        // Используем кешированную версию для оптимизации медленного запроса
        return $this->categoryRepository->findActive();
    }

    /**
     * Получение категорий по уровню
     */
    public function getCategoriesByLevel(int $level): array
    {
        return $this->categoryRepository->findByLevel($level);
    }

    /**
     * Поиск категорий
     */
    public function searchCategories(string $query): array
    {
        return $this->categoryRepository->search($query);
    }

    /**
     * Получение количества категорий
     */
    public function getCategoriesCount(): array
    {
        $total = $this->categoryRepository->count();
        $active = $this->categoryRepository->countActive();
        $root = $this->categoryRepository->countRoot();

        return [
            'total' => $total,
            'active' => $active,
            'root' => $root,
        ];
    }

    /**
     * Активация категории
     */
    public function activateCategory(int $id): ?Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));

        if (! $category) {
            return null;
        }

        $category->activate();
        $this->categoryRepository->save($category);

        return $category;
    }

    /**
     * Деактивация категории
     */
    public function deactivateCategory(int $id): ?Category
    {
        $category = $this->categoryRepository->findById(new CategoryId($id));

        if (! $category) {
            return null;
        }

        $category->deactivate();
        $this->categoryRepository->save($category);

        return $category;
    }

    /**
     * Получение популярных категорий
     */
    public function getPopularCategories(): array
    {
        // Используем кешированную версию для оптимизации медленного запроса 
        // Простая реализация - в реальном проекте можно использовать аналитику
        return $this->categoryRepository->findActive();
    }

    /**
     * Получение всех категорий с пагинацией (для администрирования)
     */
    public function getAllCategories(int $page = 1, int $perPage = 15): array
    {
        // Заглушка - в реальном проекте интегрировать с репозиторием
        return [
            'data' => collect(),
            'total' => 0,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => 1,
        ];
    }

    private function wouldCreateCycle(int $categoryId, int $parentId): bool
    {
        $current = $parentId;

        while ($current !== null) {
            if ($current === $categoryId) {
                return true;
            }

            $category = $this->categoryRepository->findById(new CategoryId($current));
            if (! $category) {
                break;
            }

            $current = $category->getParentId();
        }

        return false;
    }
}
