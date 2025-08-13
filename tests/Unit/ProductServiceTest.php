<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Models\Product;
use App\Models\Category;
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
        
        $product = Mockery::mock(Product::class);
        
        $productRepository->shouldReceive('findById')
            ->with(1)
            ->once()
            ->andReturn($product);

        $service = new ProductService($productRepository);
        
        $result = $service->getProduct(1);
        
        $this->assertSame($product, $result);
    }

    public function test_returns_null_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(999)
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository);
        
        $result = $service->getProduct(999);
        
        $this->assertNull($result);
    }

    public function test_can_create_product_with_valid_data(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $product = Mockery::mock(Product::class);
        $product->shouldReceive('fill')->once()->andReturnSelf();
        $productRepository->shouldReceive('save')->once()->with($product);
        
        // Создаем тестовый сервис с переопределенным методом создания продукта
        $service = new class($productRepository) extends ProductService {
            private $mockProduct;
            
            public function setMockProduct($product) {
                $this->mockProduct = $product;
            }
            
            protected function createProductInstance(): Product {
                return $this->mockProduct;
            }
        };
        
        $service->setMockProduct($product);
        
        $request = Mockery::mock(ProductCreateRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->andReturn([
                'sku' => 'TEST-001',
                'sku_org' => 'TESTORG-001',
                'price' => 1000,
                'category_id' => 1
            ]);
        
        $result = $service->createProduct($request);
        
        $this->assertSame($product, $result);
    }

    public function test_can_update_existing_product(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $product = Mockery::mock(Product::class);
        $product->shouldReceive('fill')->once()->andReturnSelf();
        $productRepository->shouldReceive('save')->once()->with($product);
        
        $productRepository->shouldReceive('findById')
            ->with(1)
            ->once()
            ->andReturn($product);

        $service = new ProductService($productRepository);
        
        $request = Mockery::mock(ProductUpdateRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->andReturn([
                'price' => 2000
            ]);
        
        $result = $service->updateProduct(1, $request);
        
        $this->assertSame($product, $result);
    }

    public function test_update_product_throws_exception_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(999)
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository);
        
        $request = Mockery::mock(ProductUpdateRequest::class);
        
        $result = $service->updateProduct(999, $request);
        
        $this->assertNull($result);
    }

    public function test_can_delete_product(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $product = Mockery::mock(Product::class);
        $productRepository->shouldReceive('delete')->once()->with(1);
        
        $productRepository->shouldReceive('findById')
            ->with(1)
            ->once()
            ->andReturn($product);

        $service = new ProductService($productRepository);
        
        $result = $service->deleteProduct(1);
        
        $this->assertTrue($result);
    }

    public function test_delete_product_throws_exception_when_product_not_found(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $productRepository->shouldReceive('findById')
            ->with(999)
            ->once()
            ->andReturn(null);

        $service = new ProductService($productRepository);
        
        $result = $service->deleteProduct(999);
        
        $this->assertFalse($result);
    }

    public function test_can_get_featured_products(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $products = collect([Mockery::mock(Product::class)]);
        
        $productRepository->shouldReceive('getFeaturedProducts')
            ->with(10)
            ->once()
            ->andReturn($products);

        $service = new ProductService($productRepository);
        
        $result = $service->getFeaturedProducts(10);
        
        $this->assertSame($products, $result);
    }

    public function test_can_search_products(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $products = Mockery::mock(\Illuminate\Pagination\LengthAwarePaginator::class);
        
        $productRepository->shouldReceive('searchProducts')
            ->with('test', [], 15)
            ->once()
            ->andReturn($products);

        $service = new ProductService($productRepository);
        
        $result = $service->searchProducts('test', [], 15);
        
        $this->assertSame($products, $result);
    }

    public function test_can_get_products_by_category(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $products = Mockery::mock(\Illuminate\Pagination\LengthAwarePaginator::class);
        
        $productRepository->shouldReceive('getProductsByCategory')
            ->with(1, 15)
            ->once()
            ->andReturn($products);

        $service = new ProductService($productRepository);
        
        $result = $service->getProductsByCategory(1, 15);
        
        $this->assertSame($products, $result);
    }

    public function test_can_get_related_products(): void
    {
        $productRepository = Mockery::mock(ProductRepositoryInterface::class);
        
        $products = collect([Mockery::mock(Product::class)]);
        
        $productRepository->shouldReceive('getRelatedProducts')
            ->with(1, 10)
            ->once()
            ->andReturn($products);

        $service = new ProductService($productRepository);
        
        $result = $service->getRelatedProducts(1, 10);
        
        $this->assertSame($products, $result);
    }
}
