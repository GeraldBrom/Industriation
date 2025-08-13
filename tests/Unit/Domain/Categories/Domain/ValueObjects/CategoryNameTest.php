<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Categories\Domain\ValueObjects;

use App\Domain\Categories\Domain\ValueObjects\CategoryName;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CategoryNameTest extends TestCase
{
    public function test_valid_category_name_creation(): void
    {
        $categoryName = new CategoryName('Test Category');
        
        $this->assertInstanceOf(CategoryName::class, $categoryName);
        $this->assertEquals('Test Category', $categoryName->getValue());
    }

    public function test_category_name_with_empty_string_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Название категории не может быть пустым');
        
        new CategoryName('');
    }

    public function test_category_name_with_whitespace_only_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Название категории не может быть пустым');
        
        new CategoryName('   ');
    }



    public function test_category_name_trims_whitespace(): void
    {
        $categoryName = new CategoryName('  Test Category  ');
        
        $this->assertEquals('Test Category', $categoryName->getValue());
    }

    public function test_category_name_with_max_length(): void
    {
        $maxLengthName = str_repeat('a', 255);
        $categoryName = new CategoryName($maxLengthName);
        
        $this->assertEquals($maxLengthName, $categoryName->getValue());
    }

    public function test_category_name_exceeds_max_length_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Название категории не может быть длиннее 255 символов');
        
        $tooLongName = str_repeat('a', 256);
        new CategoryName($tooLongName);
    }

    public function test_category_name_equals(): void
    {
        $categoryName1 = new CategoryName('Test Category');
        $categoryName2 = new CategoryName('Test Category');
        $categoryName3 = new CategoryName('Another Category');
        
        $this->assertTrue($categoryName1->equals($categoryName2));
        $this->assertFalse($categoryName1->equals($categoryName3));
    }

    public function test_category_name_to_string(): void
    {
        $categoryName = new CategoryName('Test Category');
        
        $this->assertEquals('Test Category', (string) $categoryName);
    }

    public function test_category_name_from_string(): void
    {
        $categoryName = CategoryName::fromString('Test Category');
        
        $this->assertInstanceOf(CategoryName::class, $categoryName);
        $this->assertEquals('Test Category', $categoryName->getValue());
    }

    public function test_category_name_with_special_characters(): void
    {
        $specialName = 'Категория с русскими символами & спец. символами!';
        $categoryName = new CategoryName($specialName);
        
        $this->assertEquals($specialName, $categoryName->getValue());
    }

    public function test_category_name_with_numbers(): void
    {
        $nameWithNumbers = 'Category 123';
        $categoryName = new CategoryName($nameWithNumbers);
        
        $this->assertEquals($nameWithNumbers, $categoryName->getValue());
    }
}
