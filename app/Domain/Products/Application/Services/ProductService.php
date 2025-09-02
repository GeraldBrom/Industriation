<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {}

    /**
     * Получить список товаров с пагинацией
     */
    public function getProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->getProducts($filters, $perPage);
    }

    /**
     * Получить товар по ID (основной метод)
     */
    public function getProduct(int $id): ?Product
    {
        return $this->productRepository->findById($id);
    }

    /**
     * Получить товар по ID со всеми связанными данными
     */
    public function getProductWithRelations(int $id): ?Product
    {
        return $this->productRepository->findByIdWithRelations($id);
    }

    /**
     * Получить товар по slug
     */
    public function getProductBySlug(string $slug): ?Product
    {
        return $this->productRepository->findBySlugWithRelations($slug);
    }

    /**
     * Создать новый товар
     */
    public function createProduct(ProductCreateRequest $request): Product
    {
        $data = $request->validated();

        // Извлекаем category_id для создания связи
        $categoryId = $data['category_id'] ?? null;
        unset($data['category_id']); // Убираем category_id из данных для fill

        $product = $this->createProductInstance();
        $product->fill($data);

        // Сохраняем через репозиторий
        $this->productRepository->save($product);

        // Создаем связь с категорией если указана
        if ($categoryId) {
            $product->categories()->attach($categoryId, [
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        return $product;
    }

    /**
     * Создать экземпляр товара (может быть переопределен в тестах)
     */
    protected function createProductInstance(): Product
    {
        return new Product;
    }

    /**
     * Обновить товар
     */
    public function updateProduct(int $id, ProductUpdateRequest $request): ?Product
    {
        $product = $this->productRepository->findById($id);

        if (! $product) {
            return null;
        }

        $data = $request->validated();
        $product->fill($data);

        // Сохраняем через репозиторий
        $this->productRepository->save($product);

        return $product;
    }

    /**
     * Удалить товар
     */
    public function deleteProduct(int $id): bool
    {
        $product = $this->productRepository->findById($id);

        if (! $product) {
            return false;
        }

        try {
            $this->productRepository->delete($id);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Получить рекомендуемые товары
     */
    public function getFeaturedProducts(int $limit = 10): Collection
    {
        return $this->productRepository->getFeaturedProducts($limit);
    }

    /**
     * Поиск товаров
     */
    public function searchProducts(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->searchProducts($query, $filters, $perPage);
    }

    /**
     * Получить товары по категории
     */
    public function getProductsByCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->getProductsByCategory($categoryId, $perPage);
    }

    /**
     * Получить связанные товары
     */
    public function getRelatedProducts(int $productId, int $limit = 10): Collection
    {
        return $this->productRepository->getRelatedProducts($productId, $limit);
    }

    /**
     * Получить сопутствующие товары с пагинацией
     */
    public function getProductAccessories(int $productId, int $perPage = 9, int $page = 1, ?int $groupId = null): array
    {
        return $this->productRepository->getProductAccessories($productId, $perPage, $page, $groupId);
    }
}
