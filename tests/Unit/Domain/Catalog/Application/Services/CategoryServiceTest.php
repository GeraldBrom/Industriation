<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CategoryServiceTest extends TestCase
{
    private CategoryService $categoryService;

    private CategoryRepositoryInterface|MockObject $categoryRepository;

    private CategoryCacheService|MockObject $categoryCacheService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryRepository = $this->createMock(CategoryRepositoryInterface::class);
        $this->categoryCacheService = $this->createMock(CategoryCacheService::class);
        $this->categoryService = new CategoryService(
            $this->categoryRepository,
            $this->categoryCacheService
        );
    }

    public function test_get_categories(): void
    {
        $expectedCategories = [
            $this->createCategory(1, 'Category 1'),
            $this->createCategory(2, 'Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findActive')
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getCategories();

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_category_tree(): void
    {
        $expectedTree = [
            'id' => 1,
            'name' => 'Root Category',
            'children' => [
                ['id' => 2, 'name' => 'Child Category'],
            ],
        ];

        $this->categoryCacheService
            ->expects($this->once())
            ->method('getCategoriesTree')
            ->willReturn($expectedTree);

        $result = $this->categoryService->getCategoryTree();

        $this->assertSame($expectedTree, $result);
    }

    public function test_get_category_by_id(): void
    {
        $categoryId = new CategoryId(1);
        $expectedCategory = $this->createCategory(1, 'Test Category');

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($expectedCategory);

        $result = $this->categoryService->getCategoryById(1);

        $this->assertSame($expectedCategory, $result);
    }

    public function test_get_category_by_id_not_found(): void
    {
        $categoryId = new CategoryId(999);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn(null);

        $result = $this->categoryService->getCategoryById(999);

        $this->assertNull($result);
    }

    public function test_get_category_by_slug(): void
    {
        $slug = 'test-category';
        $expectedCategory = $this->createCategory(1, 'Test Category');

        $this->categoryRepository
            ->expects($this->once())
            ->method('findBySlug')
            ->with($slug)
            ->willReturn($expectedCategory);

        $result = $this->categoryService->getCategoryBySlug($slug);

        $this->assertSame($expectedCategory, $result);
    }

    public function test_get_root_categories(): void
    {
        $expectedCategories = [
            $this->createCategory(1, 'Root Category 1'),
            $this->createCategory(2, 'Root Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findRootCategories')
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getRootCategories();

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_child_categories(): void
    {
        $categoryId = new CategoryId(1);
        $expectedCategories = [
            $this->createCategory(2, 'Child Category 1'),
            $this->createCategory(3, 'Child Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findChildren')
            ->with($this->equalTo($categoryId))
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getChildCategories(1);

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_category_path(): void
    {
        $categoryId = new CategoryId(1);
        $category = $this->createCategory(1, 'Test Category');
        $expectedPath = [
            ['id' => 1, 'name' => 'Root'],
            ['id' => 1, 'name' => 'Test Category'],
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($category);

        $this->categoryRepository
            ->expects($this->once())
            ->method('getCategoryPath')
            ->with($this->equalTo($categoryId))
            ->willReturn($expectedPath);

        $result = $this->categoryService->getCategoryPath(1);

        $this->assertSame($expectedPath, $result);
    }

    public function test_get_category_path_category_not_found(): void
    {
        $categoryId = new CategoryId(999);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Категория не найдена');

        $this->categoryService->getCategoryPath(999);
    }

    public function test_delete_category(): void
    {
        $categoryId = new CategoryId(1);
        $category = $this->createCategory(1, 'Test Category');

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($category);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findChildren')
            ->with($this->equalTo($categoryId))
            ->willReturn([]);

        $this->categoryRepository
            ->expects($this->once())
            ->method('delete')
            ->with($this->equalTo($categoryId));

        $this->categoryService->deleteCategory(1);
    }

    public function test_delete_category_not_found(): void
    {
        $categoryId = new CategoryId(999);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Категория не найдена');

        $this->categoryService->deleteCategory(999);
    }

    public function test_delete_category_with_children(): void
    {
        $categoryId = new CategoryId(1);
        $category = $this->createCategory(1, 'Test Category');
        $children = [$this->createCategory(2, 'Child Category')];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($category);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findChildren')
            ->with($this->equalTo($categoryId))
            ->willReturn($children);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Нельзя удалить категорию, у которой есть дочерние категории');

        $this->categoryService->deleteCategory(1);
    }

    public function test_get_active_categories(): void
    {
        $expectedCategories = [
            $this->createCategory(1, 'Active Category 1'),
            $this->createCategory(2, 'Active Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findActive')
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getActiveCategories();

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_categories_by_level(): void
    {
        $level = 1;
        $expectedCategories = [
            $this->createCategory(2, 'Level 1 Category 1'),
            $this->createCategory(3, 'Level 1 Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findByLevel')
            ->with($level)
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getCategoriesByLevel($level);

        $this->assertSame($expectedCategories, $result);
    }

    public function test_search_categories(): void
    {
        $query = 'test';
        $expectedCategories = [
            $this->createCategory(1, 'Test Category'),
            $this->createCategory(2, 'Another Test Category'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('search')
            ->with($query)
            ->willReturn($expectedCategories);

        $result = $this->categoryService->searchCategories($query);

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_categories_count(): void
    {
        $expectedCount = [
            'total' => 10,
            'active' => 8,
            'root' => 3,
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('count')
            ->willReturn(10);

        $this->categoryRepository
            ->expects($this->once())
            ->method('countActive')
            ->willReturn(8);

        $this->categoryRepository
            ->expects($this->once())
            ->method('countRoot')
            ->willReturn(3);

        $result = $this->categoryService->getCategoriesCount();

        $this->assertEquals($expectedCount, $result);
    }

    public function test_activate_category(): void
    {
        $categoryId = new CategoryId(1);
        $category = $this->createCategory(1, 'Test Category');

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($category);

        $this->categoryRepository
            ->expects($this->once())
            ->method('save')
            ->with($category);

        $result = $this->categoryService->activateCategory(1);

        $this->assertSame($category, $result);
    }

    public function test_activate_category_not_found(): void
    {
        $categoryId = new CategoryId(999);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn(null);

        $result = $this->categoryService->activateCategory(999);

        $this->assertNull($result);
    }

    public function test_deactivate_category(): void
    {
        $categoryId = new CategoryId(1);
        $category = $this->createCategory(1, 'Test Category');

        $this->categoryRepository
            ->expects($this->once())
            ->method('findById')
            ->with($this->equalTo($categoryId))
            ->willReturn($category);

        $this->categoryRepository
            ->expects($this->once())
            ->method('save')
            ->with($category);

        $result = $this->categoryService->deactivateCategory(1);

        $this->assertSame($category, $result);
    }

    public function test_get_popular_categories(): void
    {
        $expectedCategories = [
            $this->createCategory(1, 'Popular Category 1'),
            $this->createCategory(2, 'Popular Category 2'),
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findActive')
            ->willReturn($expectedCategories);

        $result = $this->categoryService->getPopularCategories();

        $this->assertSame($expectedCategories, $result);
    }

    public function test_get_all_categories(): void
    {
        $result = $this->categoryService->getAllCategories(1, 15);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('per_page', $result);
        $this->assertArrayHasKey('current_page', $result);
        $this->assertArrayHasKey('last_page', $result);
    }

    private function createCategory(int $id, string $name): Category
    {
        return new Category(
            id: new CategoryId($id),
            name: $name,
            slug: new CategorySlug(strtolower(str_replace(' ', '-', $name))),
            description: 'Test Description',
            parentId: null,
            isActive: true
        );
    }
}
