<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Categories\Domain\ValueObjects;

use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CategorySlugTest extends TestCase
{
    public function test_valid_category_slug_creation(): void
    {
        $categorySlug = new CategorySlug('test-category');
        
        $this->assertInstanceOf(CategorySlug::class, $categorySlug);
        $this->assertEquals('test-category', $categorySlug->getValue());
    }

    public function test_category_slug_with_empty_string_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории не может быть пустым');
        
        new CategorySlug('');
    }

    public function test_category_slug_with_whitespace_only_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории не может быть пустым');
        
        new CategorySlug('   ');
    }

    public function test_category_slug_trims_whitespace(): void
    {
        $categorySlug = new CategorySlug('  test-category  ');
        
        $this->assertEquals('test-category', $categorySlug->getValue());
    }

    public function test_category_slug_with_max_length(): void
    {
        $maxLengthSlug = str_repeat('a', 255);
        $categorySlug = new CategorySlug($maxLengthSlug);
        
        $this->assertEquals($maxLengthSlug, $categorySlug->getValue());
    }

    public function test_category_slug_exceeds_max_length_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории не может быть длиннее 255 символов');
        
        $tooLongSlug = str_repeat('a', 256);
        new CategorySlug($tooLongSlug);
    }

    public function test_category_slug_with_invalid_characters_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только латинские буквы в нижнем регистре, цифры и дефисы');
        
        new CategorySlug('test_category');
    }

    public function test_category_slug_with_uppercase_letters_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только латинские буквы в нижнем регистре, цифры и дефисы');
        
        new CategorySlug('Test-Category');
    }

    public function test_category_slug_with_spaces_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только латинские буквы в нижнем регистре, цифры и дефисы');
        
        new CategorySlug('test category');
    }

    public function test_category_slug_with_special_characters_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории может содержать только латинские буквы в нижнем регистре, цифры и дефисы');
        
        new CategorySlug('test@category');
    }

    public function test_valid_category_slug_with_numbers(): void
    {
        $categorySlug = new CategorySlug('test-category-123');
        
        $this->assertEquals('test-category-123', $categorySlug->getValue());
    }

    public function test_valid_category_slug_with_multiple_dashes(): void
    {
        $categorySlug = new CategorySlug('test--category');
        
        $this->assertEquals('test--category', $categorySlug->getValue());
    }

    public function test_category_slug_equals(): void
    {
        $categorySlug1 = new CategorySlug('test-category');
        $categorySlug2 = new CategorySlug('test-category');
        $categorySlug3 = new CategorySlug('another-category');
        
        $this->assertTrue($categorySlug1->equals($categorySlug2));
        $this->assertFalse($categorySlug1->equals($categorySlug3));
    }

    public function test_category_slug_to_string(): void
    {
        $categorySlug = new CategorySlug('test-category');
        
        $this->assertEquals('test-category', (string) $categorySlug);
    }

    public function test_category_slug_from_string(): void
    {
        $categorySlug = CategorySlug::fromString('test-category');
        
        $this->assertInstanceOf(CategorySlug::class, $categorySlug);
        $this->assertEquals('test-category', $categorySlug->getValue());
    }

    public function test_generate_from_name_simple(): void
    {
        $slug = CategorySlug::generateFromName('Test Category');
        
        $this->assertEquals('test-category', $slug->getValue());
    }

    public function test_generate_from_name_with_special_characters(): void
    {
        $slug = CategorySlug::generateFromName('Test & Category!');
        
        $this->assertEquals('test-category', $slug->getValue());
    }

    public function test_generate_from_name_with_numbers(): void
    {
        $slug = CategorySlug::generateFromName('Category 123');
        
        $this->assertEquals('category-123', $slug->getValue());
    }

    public function test_generate_from_name_with_multiple_spaces(): void
    {
        $slug = CategorySlug::generateFromName('Test   Category');
        
        $this->assertEquals('test-category', $slug->getValue());
    }

    public function test_generate_from_name_with_leading_trailing_spaces(): void
    {
        $slug = CategorySlug::generateFromName('  Test Category  ');
        
        $this->assertEquals('test-category', $slug->getValue());
    }

    public function test_generate_from_name_with_cyrillic(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Slug категории не может быть пустым');
        
        CategorySlug::generateFromName('Тестовая Категория');
    }
}

