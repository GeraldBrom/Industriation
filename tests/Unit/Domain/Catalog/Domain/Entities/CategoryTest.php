<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Domain\Entities;

use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use PHPUnit\Framework\TestCase;

class CategoryTest extends TestCase
{
    private Category $category;

    private CategoryId $categoryId;

    private CategorySlug $categorySlug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryId = new CategoryId(1);
        $this->categorySlug = new CategorySlug('test-category');

        $this->category = new Category(
            id: $this->categoryId,
            name: 'Test Category',
            slug: $this->categorySlug,
            description: 'Test Description',
            parentId: null,
            isActive: true,
            sortOrder: 1,
            metaTitle: 'Test Meta Title',
            metaDescription: 'Test Meta Description',
            image: 'test-image.jpg'
        );
    }

    public function test_category_creation(): void
    {
        $this->assertInstanceOf(Category::class, $this->category);
        $this->assertEquals($this->categoryId, $this->category->getId());
        $this->assertEquals('Test Category', $this->category->getName());
        $this->assertEquals($this->categorySlug, $this->category->getSlug());
        $this->assertEquals('Test Description', $this->category->getDescription());
        $this->assertNull($this->category->getParentId());
        $this->assertTrue($this->category->isActive());
        $this->assertEquals(1, $this->category->getSortOrder());
        $this->assertEquals('Test Meta Title', $this->category->getMetaTitle());
        $this->assertEquals('Test Meta Description', $this->category->getMetaDescription());
        $this->assertEquals('test-image.jpg', $this->category->getImage());
        $this->assertInstanceOf(\DateTimeImmutable::class, $this->category->getCreatedAt());
        $this->assertInstanceOf(\DateTimeImmutable::class, $this->category->getUpdatedAt());
    }

    public function test_category_creation_with_empty_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Название категории не может быть пустым');

        new Category(
            id: $this->categoryId,
            name: '',
            slug: $this->categorySlug,
            description: 'Description',
            parentId: null,
            isActive: true
        );
    }

    public function test_category_with_parent(): void
    {
        $categoryWithParent = new Category(
            id: new CategoryId(2),
            name: 'Child Category',
            slug: new CategorySlug('child-category'),
            description: 'Child Description',
            parentId: 1,
            isActive: true
        );

        $this->assertEquals(1, $categoryWithParent->getParentId());
        $this->assertTrue($categoryWithParent->hasParent());
        $this->assertFalse($categoryWithParent->isRootCategory());
    }

    public function test_update_info(): void
    {
        $this->category->updateInfo(
            'New Category Name',
            'New Description',
            'New Meta Title',
            'New Meta Description'
        );

        $this->assertEquals('New Category Name', $this->category->getName());
        $this->assertEquals('New Description', $this->category->getDescription());
        $this->assertEquals('New Meta Title', $this->category->getMetaTitle());
        $this->assertEquals('New Meta Description', $this->category->getMetaDescription());
    }

    public function test_update_info_with_empty_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Название категории не может быть пустым');

        $this->category->updateInfo('', 'Description');
    }

    public function test_activate(): void
    {
        $this->category->deactivate();
        $this->assertFalse($this->category->isActive());

        $this->category->activate();
        $this->assertTrue($this->category->isActive());
    }

    public function test_deactivate(): void
    {
        $this->category->deactivate();
        $this->assertFalse($this->category->isActive());
    }

    public function test_update_sort_order(): void
    {
        $this->category->updateSortOrder(5);
        $this->assertEquals(5, $this->category->getSortOrder());
    }

    public function test_set_parent(): void
    {
        $this->category->setParent(2);
        $this->assertEquals(2, $this->category->getParentId());
        $this->assertTrue($this->category->hasParent());
        $this->assertFalse($this->category->isRootCategory());
    }

    public function test_set_parent_to_null(): void
    {
        $this->category->setParent(2);
        $this->assertTrue($this->category->hasParent());

        $this->category->setParent(null);
        $this->assertNull($this->category->getParentId());
        $this->assertFalse($this->category->hasParent());
        $this->assertTrue($this->category->isRootCategory());
    }

    public function test_set_parent_to_self(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Категория не может быть родителем для самой себя');

        $this->category->setParent(1);
    }

    public function test_set_image(): void
    {
        $this->category->setImage('new-image.jpg');
        $this->assertEquals('new-image.jpg', $this->category->getImage());
    }

    public function test_set_image_to_null(): void
    {
        $this->category->setImage(null);
        $this->assertNull($this->category->getImage());
    }

    public function test_is_root_category(): void
    {
        $this->assertTrue($this->category->isRootCategory());

        $this->category->setParent(2);
        $this->assertFalse($this->category->isRootCategory());
    }

    public function test_has_parent(): void
    {
        $this->assertFalse($this->category->hasParent());

        $this->category->setParent(2);
        $this->assertTrue($this->category->hasParent());
    }

    public function test_to_array(): void
    {
        $array = $this->category->toArray();

        $expectedKeys = [
            'id', 'name', 'slug', 'description', 'parent_id', 'is_active',
            'sort_order', 'meta_title', 'meta_description', 'image',
            'created_at', 'updated_at',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $array);
        }

        $this->assertEquals(1, $array['id']);
        $this->assertEquals('Test Category', $array['name']);
        $this->assertEquals('test-category', $array['slug']);
        $this->assertEquals('Test Description', $array['description']);
        $this->assertNull($array['parent_id']);
        $this->assertTrue($array['is_active']);
        $this->assertEquals(1, $array['sort_order']);
        $this->assertEquals('Test Meta Title', $array['meta_title']);
        $this->assertEquals('Test Meta Description', $array['meta_description']);
        $this->assertEquals('test-image.jpg', $array['image']);
        $this->assertIsString($array['created_at']);
        $this->assertIsString($array['updated_at']);
    }

    public function test_updated_at_changes_on_updates(): void
    {
        $initialUpdatedAt = $this->category->getUpdatedAt();

        // Небольшая пауза чтобы убедиться что время изменится
        usleep(1000);

        $this->category->updateInfo('New Name', 'New Description');
        $this->assertNotEquals($initialUpdatedAt, $this->category->getUpdatedAt());
    }
}
