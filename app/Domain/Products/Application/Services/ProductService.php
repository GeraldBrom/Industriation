<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use App\Domain\Products\Domain\Entities\Product;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductSlug;
use App\Domain\Products\Domain\ValueObjects\SKU;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private CategoryRepositoryInterface $categoryRepository
    ) {}

    public function getProducts(
        ?int $categoryId = null,
        ?string $search = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?bool $inStock = null,
        string $sort = 'name',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->productRepository->findAll(
            $categoryId,
            $search,
            $minPrice,
            $maxPrice,
            $inStock,
            $sort,
            $page,
            $perPage
        );
    }

    public function getProductById(int $id): ?Product
    {
        return $this->productRepository->findById(new ProductId($id));
    }

    public function getProductBySlug(string $slug): ?Product
    {
        return $this->productRepository->findBySlug($slug);
    }

    public function getFeaturedProducts(int $limit = 10): array
    {
        return $this->productRepository->findFeatured($limit);
    }

    public function getProductsByCategory(int $categoryId, int $limit = 20): array
    {
        return $this->productRepository->findByCategory($categoryId, $limit);
    }

    public function getRelatedProducts(int $productId, int $limit = 6): array
    {
        return $this->productRepository->findRelated(new ProductId($productId), $limit);
    }

    public function createProduct(array $data): Product
    {
        // Валидация категории
        $categoryId = new \App\Domain\Catalog\Domain\ValueObjects\CategoryId($data['category_id']);
        $category = $this->categoryRepository->findById($categoryId);
        
        if (!$category) {
            throw new \InvalidArgumentException('Категория не найдена');
        }

        // Проверка уникальности SKU
        $sku = new SKU($data['sku']);
        if ($this->productRepository->existsBySku($sku)) {
            throw new \InvalidArgumentException('Товар с таким SKU уже существует');
        }

        // Создание slug
        $slug = ProductSlug::fromString($data['name']);
        
        // Проверка уникальности slug
        $originalSlug = $slug->getValue();
        $counter = 1;
        while ($this->productRepository->existsBySlug($slug->getValue())) {
            $slug = new ProductSlug($originalSlug . '-' . $counter);
            $counter++;
        }

        $product = new Product(
            id: new ProductId(0), // Будет установлен при сохранении
            name: $data['name'],
            slug: $slug,
            description: $data['description'] ?? '',
            price: new Money($data['price']),
            salePrice: isset($data['sale_price']) ? new Money($data['sale_price']) : null,
            sku: $sku,
            stockQuantity: $data['stock_quantity'] ?? 0,
            isActive: $data['is_active'] ?? true,
            isFeatured: $data['is_featured'] ?? false,
            categoryId: $data['category_id'],
            attributes: new Collection($data['attributes'] ?? []),
            specifications: new Collection($data['specifications'] ?? []),
            images: new Collection($data['images'] ?? [])
        );

        $this->productRepository->save($product);

        // Обновляем счетчик товаров в категории
        $category->incrementProductsCount();
        $this->categoryRepository->save($category);

        return $product;
    }

    public function updateProduct(int $id, array $data): Product
    {
        $product = $this->productRepository->findById(new ProductId($id));
        
        if (!$product) {
            throw new \InvalidArgumentException('Товар не найден');
        }

        // Обновление основной информации
        if (isset($data['name'], $data['description'], $data['category_id'])) {
            // Валидация категории
            $categoryId = new \App\Domain\Catalog\Domain\ValueObjects\CategoryId($data['category_id']);
            $category = $this->categoryRepository->findById($categoryId);
            
            if (!$category) {
                throw new \InvalidArgumentException('Категория не найдена');
            }

            $product->updateInfo($data['name'], $data['description'], $data['category_id']);
        }

        // Обновление цены
        if (isset($data['price'])) {
            $product->updatePrice(new Money($data['price']));
        }

        if (isset($data['sale_price'])) {
            $salePrice = $data['sale_price'] ? new Money($data['sale_price']) : null;
            $product->setSalePrice($salePrice);
        }

        // Обновление остатков
        if (isset($data['stock_quantity'])) {
            $product->updateStock($data['stock_quantity']);
        }

        // Статусы
        if (isset($data['is_active'])) {
            if ($data['is_active']) {
                $product->activate();
            } else {
                $product->deactivate();
            }
        }

        if (isset($data['is_featured'])) {
            $product->setFeatured($data['is_featured']);
        }

        // Атрибуты и спецификации
        if (isset($data['attributes'])) {
            foreach ($data['attributes'] as $key => $value) {
                $product->addAttribute($key, $value);
            }
        }

        if (isset($data['specifications'])) {
            foreach ($data['specifications'] as $key => $value) {
                $product->addSpecification($key, $value);
            }
        }

        $this->productRepository->save($product);

        return $product;
    }

    public function deleteProduct(int $id): void
    {
        $product = $this->productRepository->findById(new ProductId($id));
        
        if (!$product) {
            throw new \InvalidArgumentException('Товар не найден');
        }

        // Обновляем счетчик товаров в категории
        $categoryId = new \App\Domain\Catalog\Domain\ValueObjects\CategoryId($product->getCategoryId());
        $category = $this->categoryRepository->findById($categoryId);
        if ($category) {
            $category->decrementProductsCount();
            $this->categoryRepository->save($category);
        }

        $this->productRepository->delete(new ProductId($id));
    }

    public function updateStock(int $id, int $quantity): void
    {
        $product = $this->productRepository->findById(new ProductId($id));
        
        if (!$product) {
            throw new \InvalidArgumentException('Товар не найден');
        }

        $product->updateStock($quantity);
        $this->productRepository->save($product);
    }

    public function decreaseStock(int $id, int $quantity): void
    {
        $product = $this->productRepository->findById(new ProductId($id));
        
        if (!$product) {
            throw new \InvalidArgumentException('Товар не найден');
        }

        $product->decreaseStock($quantity);
        $this->productRepository->save($product);
    }

    public function increaseStock(int $id, int $quantity): void
    {
        $product = $this->productRepository->findById(new ProductId($id));
        
        if (!$product) {
            throw new \InvalidArgumentException('Товар не найден');
        }

        $product->increaseStock($quantity);
        $this->productRepository->save($product);
    }
} 