<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryCacheServiceTest extends TestCase
{
    use RefreshDatabase;

    private CategoryCacheService $categoryCacheService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->categoryCacheService = new CategoryCacheService();
        
        // Очищаем кэш перед каждым тестом
        Cache::flush();
    }

    public function test_gets_categories_tree_from_cache(): void
    {
        // Создаем тестовые категории
        $rootCategory = Category::factory()->create([
            'name' => 'Root Category',
            'parent_id' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Первый вызов должен создать кэш
        $tree1 = $this->categoryCacheService->getCategoriesTree();
        
        // Второй вызов должен получить данные из кэша
        $tree2 = $this->categoryCacheService->getCategoriesTree();
        
        $this->assertEquals($tree1, $tree2);
        $this->assertIsArray($tree1);
        $this->assertNotEmpty($tree1);
        
        // Проверяем, что данные действительно кэшированы
        $this->assertTrue(Cache::has('categories:tree'));
    }

    public function test_gets_child_categories_ids(): void
    {
        // Создаем иерархию категорий
        $rootCategory = Category::factory()->create([
            'name' => 'Root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        $grandchildCategory = Category::factory()->create([
            'name' => 'Grandchild',
            'parent_id' => $childCategory->id,
            'is_active' => true,
        ]);

        // Получаем дочерние категории
        $childIds = $this->categoryCacheService->getChildCategoriesIds($rootCategory->id);

        $this->assertIsArray($childIds);
        $this->assertContains($childCategory->id, $childIds);
        $this->assertContains($grandchildCategory->id, $childIds);
        $this->assertNotContains($rootCategory->id, $childIds); // Сама категория не должна включаться
    }

    public function test_excludes_inactive_categories_from_child_ids(): void
    {
        $rootCategory = Category::factory()->create([
            'name' => 'Root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $activeChild = Category::factory()->create([
            'name' => 'Active Child',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        $inactiveChild = Category::factory()->create([
            'name' => 'Inactive Child',
            'parent_id' => $rootCategory->id,
            'is_active' => false,
        ]);

        $childIds = $this->categoryCacheService->getChildCategoriesIds($rootCategory->id);

        $this->assertContains($activeChild->id, $childIds);
        $this->assertNotContains($inactiveChild->id, $childIds);
    }

    public function test_caches_child_categories_ids(): void
    {
        $rootCategory = Category::factory()->create([
            'name' => 'Root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        // Первый вызов
        $childIds1 = $this->categoryCacheService->getChildCategoriesIds($rootCategory->id);
        
        // Проверяем, что данные кэшированы
        $cacheKey = 'categories:children:' . $rootCategory->id;
        $this->assertTrue(Cache::has($cacheKey));
        
        // Второй вызов должен вернуть те же данные из кэша
        $childIds2 = $this->categoryCacheService->getChildCategoriesIds($rootCategory->id);
        
        $this->assertEquals($childIds1, $childIds2);
    }

    public function test_gets_category_path(): void
    {
        // Создаем иерархию: Root -> Child -> Grandchild
        $rootCategory = Category::factory()->create([
            'name' => 'Root',
            'slug' => 'root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child',
            'slug' => 'child',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        $grandchildCategory = Category::factory()->create([
            'name' => 'Grandchild',
            'slug' => 'grandchild',
            'parent_id' => $childCategory->id,
            'is_active' => true,
        ]);

        $path = $this->categoryCacheService->getCategoryPath($grandchildCategory->id);

        $this->assertIsArray($path);
        $this->assertCount(3, $path);
        
        // Проверяем правильный порядок (от корня к текущей категории)
        $this->assertEquals('Root', $path[0]['name']);
        $this->assertEquals('Child', $path[1]['name']);
        $this->assertEquals('Grandchild', $path[2]['name']);
    }

    public function test_caches_category_path(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // Первый вызов
        $path1 = $this->categoryCacheService->getCategoryPath($category->id);
        
        // Проверяем, что данные кэшированы
        $cacheKey = 'categories:path:' . $category->id;
        $this->assertTrue(Cache::has($cacheKey));
        
        // Второй вызов должен вернуть те же данные из кэша
        $path2 = $this->categoryCacheService->getCategoryPath($category->id);
        
        $this->assertEquals($path1, $path2);
    }

    public function test_clears_cache(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
        ]);

        // Создаем кэш
        $this->categoryCacheService->getCategoriesTree();
        $this->categoryCacheService->getChildCategoriesIds($category->id);
        $this->categoryCacheService->getCategoryPath($category->id);

        // Проверяем, что кэш существует
        $this->assertTrue(Cache::has('categories:tree'));

        // Очищаем кэш
        $this->categoryCacheService->clearCache();

        // Проверяем, что кэш очищен
        $this->assertFalse(Cache::has('categories:tree'));
    }

    public function test_invalidates_category_cache(): void
    {
        $parentCategory = Category::factory()->create([
            'name' => 'Parent',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child',
            'parent_id' => $parentCategory->id,
            'is_active' => true,
        ]);

        // Создаем кэш для дочерней категории
        $this->categoryCacheService->getChildCategoriesIds($childCategory->id);
        $this->categoryCacheService->getCategoryPath($childCategory->id);

        $childCacheKey = 'categories:children:' . $childCategory->id;
        $pathCacheKey = 'categories:path:' . $childCategory->id;

        $this->assertTrue(Cache::has($childCacheKey));
        $this->assertTrue(Cache::has($pathCacheKey));

        // Инвалидируем кэш
        $this->categoryCacheService->invalidateCategoryCache($childCategory->id);

        // Проверяем, что кэш очищен
        $this->assertFalse(Cache::has($childCacheKey));
        $this->assertFalse(Cache::has($pathCacheKey));
    }

    public function test_builds_tree_correctly(): void
    {
        // Создаем иерархию категорий
        $root1 = Category::factory()->create([
            'name' => 'Root 1',
            'parent_id' => null,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $child1 = Category::factory()->create([
            'name' => 'Child 1',
            'parent_id' => $root1->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $child2 = Category::factory()->create([
            'name' => 'Child 2',
            'parent_id' => $root1->id,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $tree = $this->categoryCacheService->getCategoriesTree();

        $this->assertIsArray($tree);
        $this->assertNotEmpty($tree);
        
        // Найдем нашу root категорию в дереве
        $rootNode = collect($tree)->firstWhere('id', $root1->id);
        $this->assertNotNull($rootNode);
        $this->assertEquals('Root 1', $rootNode['name']);
        
        // Проверим, что дочерние категории присутствуют
        $this->assertArrayHasKey('children', $rootNode);
        $this->assertCount(2, $rootNode['children']);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
