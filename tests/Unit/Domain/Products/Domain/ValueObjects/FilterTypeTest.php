<?php

namespace Tests\Unit\Domain\Products\Domain\ValueObjects;

use App\Domain\Products\Domain\ValueObjects\FilterType;
use PHPUnit\Framework\TestCase;

class FilterTypeTest extends TestCase
{
    public function test_can_create_select_type()
    {
        $type = FilterType::SELECT;

        $this->assertEquals('select', $type->toString());
        $this->assertTrue($type->isSelect());
        $this->assertFalse($type->isRange());
    }

    public function test_can_create_range_type()
    {
        $type = FilterType::RANGE;

        $this->assertEquals('range', $type->toString());
        $this->assertTrue($type->isRange());
        $this->assertFalse($type->isSelect());
    }



    public function test_can_create_color_type()
    {
        $type = FilterType::COLOR;

        $this->assertEquals('color', $type->toString());
        $this->assertFalse($type->isRange());
        $this->assertFalse($type->isSelect());
    }

    public function test_can_create_group_type()
    {
        $type = FilterType::GROUP;

        $this->assertEquals('group', $type->toString());
        $this->assertFalse($type->isRange());
        $this->assertFalse($type->isSelect());
    }

    public function test_can_create_from_string()
    {
        $select = FilterType::fromString('select');
        $range = FilterType::fromString('range');
        $color = FilterType::fromString('color');
        $group = FilterType::fromString('group');

        $this->assertEquals(FilterType::SELECT, $select);
        $this->assertEquals(FilterType::RANGE, $range);
        $this->assertEquals(FilterType::COLOR, $color);
        $this->assertEquals(FilterType::GROUP, $group);
    }

    public function test_throws_exception_for_invalid_string()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Неизвестный тип фильтра: invalid');

        FilterType::fromString('invalid');
    }

    public function test_enum_values_are_correct()
    {
        $this->assertEquals('select', FilterType::SELECT->value);
        $this->assertEquals('range', FilterType::RANGE->value);
        $this->assertEquals('color', FilterType::COLOR->value);
        $this->assertEquals('group', FilterType::GROUP->value);
    }
}
