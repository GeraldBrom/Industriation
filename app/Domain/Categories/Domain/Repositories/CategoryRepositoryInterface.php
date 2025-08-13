<?php

declare(strict_types=1);

namespace App\Domain\Categories\Domain\Repositories;

use App\Domain\Categories\Domain\Entities\Category;
use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use Illuminate\Support\Collection;

interface CategoryRepositoryInterface
{
    /**
     * Найти категорию по ID
     */
    public function findById(CategoryId $id): ?Category;

    /**
     * Найти категорию по slug
     */
    public function findBySlug(CategorySlug $slug): ?Category;

    /**
     * Найти категорию по названию
     */
    public function findByName(string $name): ?Category;

    /**
     * Получить все категории с пагинацией
     */
    public function getAll(int $page = 1, int $perPage = 15): array;

    /**
     * Получить все активные категории
     */
    public function getAllActive(): Collection;

    /**
     * Получить корневые категории (без родителя)
     */
    public function getRootCategories(): Collection;

    /**
     * Получить дочерние категории для указанной категории
     */
    public function getChildren(CategoryId $parentId): Collection;

    /**
     * Получить дерево категорий
     */
    public function getCategoryTree(): Collection;

    /**
     * Создать новую категорию
     */
    public function create(Category $category): Category;

    /**
     * Обновить существующую категорию
     */
    public function update(Category $category): Category;

    /**
     * Удалить категорию
     */
    public function delete(CategoryId $id): bool;

    /**
     * Проверить существование категории по slug
     */
    public function existsBySlug(CategorySlug $slug): bool;

    /**
     * Проверить существование категории по названию
     */
    public function existsByName(string $name): bool;

    /**
     * Поиск категорий по запросу
     */
    public function search(string $query): Collection;

    /**
     * Получить категории по уровню вложенности
     */
    public function getByLevel(int $level): Collection;

    /**
     * Получить количество категорий
     */
    public function count(): int;

    /**
     * Получить количество активных категорий
     */
    public function countActive(): int;
}

