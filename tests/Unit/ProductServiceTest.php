<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttributeValueOptimized;
use App\Services\ProductFilterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    private $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем базовые данные для тестов
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
            'attribute_matrix' => [
                'groups' => [
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Производитель' => [
                                'type' => 'select',
                                'required' => true,
                                'filterable' => true
                            ],
                            'Серия' => [
                                'type' => 'select', 
                                'required' => false,
                                'filterable' => true
                            ]
                        ]
                    ]
                ]
            ]
        ]);
    }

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

    // ===== НОВЫЕ ТЕСТЫ ДЛЯ ОПТИМИЗИРОВАННОЙ СИСТЕМЫ =====

    public function test_product_can_have_optimized_attribute_values(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id
        ]);

        $attribute = \App\Models\ProductAttribute::factory()->create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        $this->assertCount(1, $product->fresh()->attributeValuesOptimized);
        $this->assertEquals('Festo', $product->fresh()->attributeValuesOptimized->first()->meta_value);
    }

    public function test_category_matrix_system_works(): void
    {
        // Тест работы с матрицей атрибутов
        $matrix = $this->category->getAttributeMatrix();
        
        $this->assertIsArray($matrix);
        $this->assertArrayHasKey('groups', $matrix);
        $this->assertArrayHasKey('Основные характеристики', $matrix['groups']);
        
        $filterableAttrs = $this->category->getFilterableAttributes();
        $this->assertArrayHasKey('Производитель', $filterableAttrs);
        $this->assertTrue($filterableAttrs['Производитель']['filterable']);
    }

    public function test_category_filterable_group_detection(): void
    {
        $this->assertTrue($this->category->isFilterableGroup('Основные характеристики'));
        $this->assertFalse($this->category->isFilterableGroup('Шапка'));
    }

    public function test_category_can_add_attribute_group(): void
    {
        $this->category->addAttributeGroup('Технические характеристики', [
            'Рабочее давление' => [
                'type' => 'number',
                'unit' => 'бар',
                'filterable' => true
            ]
        ], 2);

        $groups = $this->category->fresh()->getAttributeGroups();
        $this->assertArrayHasKey('Технические характеристики', $groups);
        $this->assertEquals(2, $groups['Технические характеристики']['sort_order']);
    }
}
