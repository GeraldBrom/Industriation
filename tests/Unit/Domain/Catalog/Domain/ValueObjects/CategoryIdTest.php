<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Domain\ValueObjects;

use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use PHPUnit\Framework\TestCase;

class CategoryIdTest extends TestCase
{
    public function test_category_id_creation_with_valid_value(): void
    {
        $categoryId = new CategoryId(1);

        $this->assertEquals(1, $categoryId->getValue());
        $this->assertEquals('1', (string) $categoryId);
    }

    public function test_category_id_creation_with_invalid_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ID категории должен быть положительным числом');

        new CategoryId(0);
    }

    public function test_category_id_creation_with_negative_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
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

        $this->assertEquals('123', $categoryId->__toString());
        $this->assertEquals('123', (string) $categoryId);
    }
}
