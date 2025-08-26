<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Domain\ValueObjects;

use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use PHPUnit\Framework\TestCase;

class CategorySlugTest extends TestCase
{
    public function test_category_slug_creation_with_valid_value(): void
    {
        $categorySlug = new CategorySlug('test-category');

        $this->assertEquals('test-category', $categorySlug->getValue());
        $this->assertEquals('test-category', (string) $categorySlug);
    }

    public function test_category_slug_creation_with_empty_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории не может быть пустым');

        new CategorySlug('');
    }

    public function test_category_slug_creation_with_invalid_characters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только строчные буквы, цифры и дефисы');

        new CategorySlug('Test Category!');
    }

    public function test_category_slug_creation_with_uppercase(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только строчные буквы, цифры и дефисы');

        new CategorySlug('Test-Category');
    }

    public function test_category_slug_creation_with_numbers(): void
    {
        $categorySlug = new CategorySlug('category-123');

        $this->assertEquals('category-123', $categorySlug->getValue());
    }

    public function test_category_slug_equals(): void
    {
        $categorySlug1 = new CategorySlug('test-category');
        $categorySlug2 = new CategorySlug('test-category');
        $categorySlug3 = new CategorySlug('another-category');

        $this->assertTrue($categorySlug1->equals($categorySlug2));
        $this->assertFalse($categorySlug1->equals($categorySlug3));
    }

    public function test_category_slug_from_string(): void
    {
        $categorySlug = CategorySlug::fromString('Test Category Name');

        $this->assertEquals('test-category-name', $categorySlug->getValue());
    }

    public function test_category_slug_from_string_with_special_characters(): void
    {
        $categorySlug = CategorySlug::fromString('Test & Category @ Name!');

        $this->assertEquals('test-category-name', $categorySlug->getValue());
    }

    public function test_category_slug_from_string_with_multiple_spaces(): void
    {
        $categorySlug = CategorySlug::fromString('Test   Category   Name');

        $this->assertEquals('test-category-name', $categorySlug->getValue());
    }

    public function test_category_slug_from_string_with_leading_trailing_spaces(): void
    {
        $categorySlug = CategorySlug::fromString('   Test Category   ');

        $this->assertEquals('test-category', $categorySlug->getValue());
    }

    public function test_category_slug_to_string(): void
    {
        $categorySlug = new CategorySlug('test-category');

        $this->assertEquals('test-category', $categorySlug->__toString());
        $this->assertEquals('test-category', (string) $categorySlug);
    }
}
