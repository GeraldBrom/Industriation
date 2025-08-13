<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Domain\Repositories;

use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;

interface CategoryRepositoryInterface
{
    public function findById(CategoryId $id): ?Category;
    
    public function findBySlug(string $slug): ?Category;
    
    public function findAll(): array;
    
    public function findActive(): array;
    
    public function findRootCategories(): array;
    
    public function findByParent(?int $parentId): array;
    
    public function findChildren(CategoryId $categoryId): array;
    
    public function getTree(): array;
    
    public function save(Category $category): void;
    
    public function delete(CategoryId $id): void;
    
    public function existsBySlug(string $slug, ?CategoryId $excludeId = null): bool;
    
    public function getCount(): int;
    
    public function getCategoryPath(CategoryId $categoryId): array;

    /**
     * Получение категорий по уровню
     */
    public function findByLevel(int $level): array;

    /**
     * Поиск категорий
     */
    public function search(string $query): array;

    /**
     * Общее количество категорий
     */
    public function count(): int;

    /**
     * Количество активных категорий
     */
    public function countActive(): int;

    /**
     * Количество корневых категорий
     */
    public function countRoot(): int;
} 