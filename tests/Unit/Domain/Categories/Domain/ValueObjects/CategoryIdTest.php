<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Categories\Domain\ValueObjects;

use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CategoryIdTest extends TestCase
{
    public function test_valid_category_id_creation(): void
    {
        $categoryId = new CategoryId(1);
        
        $this->assertInstanceOf(CategoryId::class, $categoryId);
        $this->assertEquals(1, $categoryId->getValue());
    }

    public function test_category_id_with_zero_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ID категории должен быть положительным числом');
        
        new CategoryId(0);
    }

    public function test_category_id_with_negative_number_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ID категории должен быть положительным числом');
        
        new CategoryId(-1);
    }

    public function test_category_id_equals(): void
    {
        $categoryId1 = new CategoryId(1);
        $categoryId2 = new CategoryId(1);
        $categoryId3 = new CategoryId(2);
        
        $this->assertTrue($categoryId1->equals($categoryId2));
        $this->assertFalse($categoryId1->equals($categoryId3));
    }

    public function test_category_id_to_string(): void
    {
        $categoryId = new CategoryId(123);
        
        $this->assertEquals('123', (string) $categoryId);
    }

    public function test_category_id_from_int(): void
    {
        $categoryId = CategoryId::fromInt(456);
        
        $this->assertInstanceOf(CategoryId::class, $categoryId);
        $this->assertEquals(456, $categoryId->getValue());
    }

    public function test_category_id_with_large_number(): void
    {
        $largeNumber = PHP_INT_MAX;
        $categoryId = new CategoryId($largeNumber);
        
        $this->assertEquals($largeNumber, $categoryId->getValue());
    }
}

