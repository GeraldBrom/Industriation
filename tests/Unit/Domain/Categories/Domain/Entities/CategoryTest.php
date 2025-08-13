<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Categories\Domain\Entities;

use App\Domain\Categories\Domain\Entities\Category;
use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use App\Domain\Categories\Domain\ValueObjects\CategoryName;
use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class CategoryTest extends TestCase
{
    private Category $category;
    private CategoryId $categoryId;
    private CategoryName $categoryName;
    private CategorySlug $categorySlug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryId = new CategoryId(1);
        $this->categoryName = new CategoryName('Test Category');
        $this->categorySlug = new CategorySlug('test-category');

        $this->category = new Category(
            id: $this->categoryId,
            name: $this->categoryName,
            slug: $this->categorySlug,
            description: 'Test Description',
            metaTitle: 'Test Meta Title',
            metaDescription: 'Test Meta Description',
            metaKeywords: 'test, category, meta',
            mainImage: 'https://example.com/image.jpg',
            sortOrder: 1,
            isActive: true,
            parentId: null,
            level: 0,
            children: collect()
        );
    }

    public function test_category_creation(): void
    {
        $this->assertInstanceOf(Category::class, $this->category);
        $this->assertEquals($this->categoryId, $this->category->getId());
        $this->assertEquals($this->categoryName, $this->category->getName());
        $this->assertEquals($this->categorySlug, $this->category->getSlug());
        $this->assertEquals('Test Description', $this->category->getDescription());
        $this->assertEquals('Test Meta Title', $this->category->getMetaTitle());
        $this->assertEquals('Test Meta Description', $this->category->getMetaDescription());
        $this->assertEquals('test, category, meta', $this->category->getMetaKeywords());
        $this->assertEquals('https://example.com/image.jpg', $this->category->getMainImage());
        $this->assertEquals(1, $this->category->getSortOrder());
        $this->assertTrue($this->category->isActive());
        $this->assertNull($this->category->getParentId());
        $this->assertEquals(0, $this->category->getLevel());
        $this->assertInstanceOf(Collection::class, $this->category->getChildren());
    }

    public function test_category_with_parent(): void
    {
        $parentId = new CategoryId(2);
        $categoryWithParent = new Category(
            id: $this->categoryId,
            name: $this->categoryName,
            slug: $this->categorySlug,
            description: 'Test Description',
            metaTitle: null,
            metaDescription: null,
            metaKeywords: null,
            mainImage: null,
            sortOrder: 0,
            isActive: true,
            parentId: $parentId,
            level: 1,
            children: collect()
        );

        $this->assertEquals($parentId, $categoryWithParent->getParentId());
        $this->assertEquals(1, $categoryWithParent->getLevel());
        $this->assertTrue($categoryWithParent->hasParent());
        $this->assertFalse($categoryWithParent->isRoot());
    }

    public function test_category_with_children(): void
    {
        $childCategory = new Category(
            id: new CategoryId(2),
            name: new CategoryName('Child Category'),
            slug: new CategorySlug('child-category'),
            description: 'Child Description',
            metaTitle: null,
            metaDescription: null,
            metaKeywords: null,
            mainImage: null,
            sortOrder: 0,
            isActive: true,
            parentId: $this->categoryId,
            level: 1,
            children: collect()
        );

        $this->category->addChild($childCategory);

        $this->assertTrue($this->category->hasChildren());
        $this->assertEquals(1, $this->category->getChildren()->count());
        $this->assertEquals($childCategory, $this->category->getChildren()->first());
    }

    public function test_change_name(): void
    {
        $newName = new CategoryName('New Category Name');
        $this->category->changeName($newName);

        $this->assertEquals($newName, $this->category->getName());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_slug(): void
    {
        $newSlug = new CategorySlug('new-category-slug');
        $this->category->changeSlug($newSlug);

        $this->assertEquals($newSlug, $this->category->getSlug());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_description(): void
    {
        $newDescription = 'New Description';
        $this->category->changeDescription($newDescription);

        $this->assertEquals($newDescription, $this->category->getDescription());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_meta_title(): void
    {
        $newMetaTitle = 'New Meta Title';
        $this->category->changeMetaTitle($newMetaTitle);

        $this->assertEquals($newMetaTitle, $this->category->getMetaTitle());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_meta_description(): void
    {
        $newMetaDescription = 'New Meta Description';
        $this->category->changeMetaDescription($newMetaDescription);

        $this->assertEquals($newMetaDescription, $this->category->getMetaDescription());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_meta_keywords(): void
    {
        $newMetaKeywords = 'new, keywords, meta';
        $this->category->changeMetaKeywords($newMetaKeywords);

        $this->assertEquals($newMetaKeywords, $this->category->getMetaKeywords());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_main_image(): void
    {
        $newMainImage = 'https://example.com/new-image.jpg';
        $this->category->changeMainImage($newMainImage);

        $this->assertEquals($newMainImage, $this->category->getMainImage());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_change_sort_order(): void
    {
        $newSortOrder = 5;
        $this->category->changeSortOrder($newSortOrder);

        $this->assertEquals($newSortOrder, $this->category->getSortOrder());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_activate(): void
    {
        $this->category->deactivate();
        $this->assertFalse($this->category->isActive());

        $this->category->activate();
        $this->assertTrue($this->category->isActive());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_deactivate(): void
    {
        $this->category->deactivate();
        $this->assertFalse($this->category->isActive());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_set_parent(): void
    {
        $parentId = new CategoryId(3);
        $this->category->setParent($parentId);

        $this->assertEquals($parentId, $this->category->getParentId());
        $this->assertEquals(1, $this->category->getLevel());
        $this->assertTrue($this->category->hasParent());
        $this->assertFalse($this->category->isRoot());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_remove_parent(): void
    {
        $parentId = new CategoryId(3);
        $this->category->setParent($parentId);
        $this->assertTrue($this->category->hasParent());

        $this->category->setParent(null);
        $this->assertNull($this->category->getParentId());
        $this->assertEquals(0, $this->category->getLevel());
        $this->assertFalse($this->category->hasParent());
        $this->assertTrue($this->category->isRoot());
    }

    public function test_remove_child(): void
    {
        $childId = new CategoryId(2);
        $childCategory = new Category(
            id: $childId,
            name: new CategoryName('Child Category'),
            slug: new CategorySlug('child-category'),
            description: 'Child Description',
            metaTitle: null,
            metaDescription: null,
            metaKeywords: null,
            mainImage: null,
            sortOrder: 0,
            isActive: true,
            parentId: $this->categoryId,
            level: 1,
            children: collect()
        );

        $this->category->addChild($childCategory);
        $this->assertEquals(1, $this->category->getChildren()->count());

        $this->category->removeChild($childId);
        $this->assertEquals(0, $this->category->getChildren()->count());
        $this->assertNotNull($this->category->getUpdatedAt());
    }

    public function test_is_root(): void
    {
        $this->assertTrue($this->category->isRoot());

        $parentId = new CategoryId(3);
        $this->category->setParent($parentId);
        $this->assertFalse($this->category->isRoot());
    }

    public function test_has_parent(): void
    {
        $this->assertFalse($this->category->hasParent());

        $parentId = new CategoryId(3);
        $this->category->setParent($parentId);
        $this->assertTrue($this->category->hasParent());
    }

    public function test_has_children(): void
    {
        $this->assertFalse($this->category->hasChildren());

        $childCategory = new Category(
            id: new CategoryId(2),
            name: new CategoryName('Child Category'),
            slug: new CategorySlug('child-category'),
            description: 'Child Description',
            metaTitle: null,
            metaDescription: null,
            metaKeywords: null,
            mainImage: null,
            sortOrder: 0,
            isActive: true,
            parentId: $this->categoryId,
            level: 1,
            children: collect()
        );

        $this->category->addChild($childCategory);
        $this->assertTrue($this->category->hasChildren());
    }
}

