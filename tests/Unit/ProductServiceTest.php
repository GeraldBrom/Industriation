<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Domain\Entities\Product;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Products\Domain\ValueObjects\SKU;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use Mockery;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_can_get_product_by_id(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $result = $service->getProductById(1);
        
        $this->assertSame($product, $result);
    }

    public function test_returns_null_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $result = $service->getProductById(999);
        
        $this->assertNull($result);
    }

    public function test_can_create_product_with_valid_data(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $category = $this->createMockCategory();
        
        // Настройка моков
        $categoryRepository->shouldReceive('findById')
            ->with(Mockery::type(CategoryId::class))
            ->once()
            ->andReturn($category);
            
        $productRepository->shouldReceive('existsBySku')
            ->with(Mockery::type(SKU::class))
            ->once()
            ->andReturn(false);
            
        $productRepository->shouldReceive('existsBySlug')
            ->with('test-product')
            ->once()
            ->andReturn(false);
            
        $productRepository->shouldReceive('save')
            ->with(Mockery::type(Product::class))
            ->once();
            
        $categoryRepository->shouldReceive('save')
            ->with(Mockery::type(Category::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $data = [
            'name' => 'Test Product',
            'description' => 'Test Description',
            'price' => 1000,
            'category_id' => 1,
            'sku' => 'TEST-001'
        ];
        
        $result = $service->createProduct($data);
        
        $this->assertInstanceOf(Product::class, $result);
        $this->assertEquals('Test Product', $result->getName());
        $this->assertEquals('TEST-001', $result->getSku()->getValue());
    }

    public function test_create_product_throws_exception_when_category_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $categoryRepository->shouldReceive('findById')
            ->with(Mockery::type(CategoryId::class))
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $data = [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => 999,
            'sku' => 'TEST-001'
        ];
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Категория не найдена');
        
        $service->createProduct($data);
    }

    public function test_create_product_throws_exception_when_sku_already_exists(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $category = $this->createMockCategory();
        
        $categoryRepository->shouldReceive('findById')
            ->with(Mockery::type(CategoryId::class))
            ->once()
            ->andReturn($category);
            
        $productRepository->shouldReceive('existsBySku')
            ->with(Mockery::type(SKU::class))
            ->once()
            ->andReturn(true);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $data = [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => 1,
            'sku' => 'EXISTING-SKU'
        ];
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Товар с таким SKU уже существует');
        
        $service->createProduct($data);
    }

    public function test_can_update_existing_product(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        $category = $this->createMockCategory();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);
            
        $categoryRepository->shouldReceive('findById')
            ->with(Mockery::type(CategoryId::class))
            ->once()
            ->andReturn($category);
            
        $productRepository->shouldReceive('save')
            ->with(Mockery::type(Product::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $data = [
            'name' => 'Updated Product',
            'description' => 'Updated Description',
            'category_id' => 1,
            'price' => 2000
        ];
        
        $result = $service->updateProduct(1, $data);
        
        $this->assertInstanceOf(Product::class, $result);
    }

    public function test_update_product_throws_exception_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Товар не найден');
        
        $service->updateProduct(999, ['name' => 'Updated Name']);
    }

    public function test_can_delete_product(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        $category = $this->createMockCategory();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);
            
        $categoryRepository->shouldReceive('findById')
            ->with(Mockery::type(CategoryId::class))
            ->once()
            ->andReturn($category);
            
        $categoryRepository->shouldReceive('save')
            ->with(Mockery::type(Category::class))
            ->once();
            
        $productRepository->shouldReceive('delete')
            ->with(Mockery::type(ProductId::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $service->deleteProduct(1);
        
        // Если исключение не выброшено, тест прошел успешно
        $this->assertTrue(true);
    }

    public function test_delete_product_throws_exception_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository, $categoryRepository);
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Товар не найден');
        
        $service->deleteProduct(999);
    }

    public function test_can_update_stock(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);
            
        $productRepository->shouldReceive('save')
            ->with(Mockery::type(Product::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $service->updateStock(1, 50);
        
        // Если исключение не выброшено, тест прошел успешно
        $this->assertTrue(true);
    }

    public function test_can_decrease_stock(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);
            
        $productRepository->shouldReceive('save')
            ->with(Mockery::type(Product::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $service->decreaseStock(1, 5);
        
        // Если исключение не выброшено, тест прошел успешно
        $this->assertTrue(true);
    }

    public function test_can_increase_stock(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        $categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        
        $product = $this->createMockProduct();
        
        $productRepository->shouldReceive('findById')
            ->with(Mockery::type(ProductId::class))
            ->once()
            ->andReturn($product);
            
        $productRepository->shouldReceive('save')
            ->with(Mockery::type(Product::class))
            ->once();

        $service = new ProductService($productRepository, $categoryRepository);
        
        $service->increaseStock(1, 10);
        
        // Если исключение не выброшено, тест прошел успешно
        $this->assertTrue(true);
    }

    private function createMockProduct(): Product
    {
        return Mockery::mock(Product::class, [
            'getId' => new ProductId(1),
            'getName' => 'Test Product',
            'getSku' => new SKU('TEST-001'),
            'getCategoryId' => 1
        ])->makePartial();
    }

    private function createMockCategory(): Category
    {
        return Mockery::mock(Category::class, [
            'getId' => new CategoryId(1),
            'incrementProductsCount' => null,
            'decrementProductsCount' => null
        ])->makePartial();
    }
} 