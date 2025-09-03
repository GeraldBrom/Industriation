<?php

namespace Tests\Unit\Domain\Products\Domain\ValueObjects;

use App\Domain\Products\Domain\ValueObjects\FilterUnit;
use PHPUnit\Framework\TestCase;

class FilterUnitTest extends TestCase
{
    public function test_can_create_from_string()
    {
        $unit = FilterUnit::fromString('м');

        $this->assertEquals('м', $unit->getValue());
        $this->assertEquals('м', $unit->toString());
        $this->assertEquals('м', (string) $unit);
        $this->assertFalse($unit->isEmpty());
    }

    public function test_can_create_from_null_string()
    {
        $unit = FilterUnit::fromString(null);

        $this->assertNull($unit->getValue());
        $this->assertEquals('', $unit->toString());
        $this->assertEquals('', (string) $unit);
        $this->assertTrue($unit->isEmpty());
    }

    public function test_can_create_from_empty_string()
    {
        $unit = FilterUnit::fromString('');

        $this->assertNull($unit->getValue());
        $this->assertEquals('', $unit->toString());
        $this->assertTrue($unit->isEmpty());
    }

    public function test_trims_whitespace()
    {
        $unit = FilterUnit::fromString('  мм  ');

        $this->assertEquals('мм', $unit->getValue());
        $this->assertEquals('мм', $unit->toString());
        $this->assertFalse($unit->isEmpty());
    }

    public function test_can_create_empty()
    {
        $unit = FilterUnit::empty();

        $this->assertNull($unit->getValue());
        $this->assertEquals('', $unit->toString());
        $this->assertTrue($unit->isEmpty());
    }

    public function test_can_compare_units()
    {
        $unit1 = FilterUnit::fromString('м');
        $unit2 = FilterUnit::fromString('м');
        $unit3 = FilterUnit::fromString('мм');
        $unit4 = FilterUnit::empty();
        $unit5 = FilterUnit::empty();

        $this->assertTrue($unit1->equals($unit2));
        $this->assertFalse($unit1->equals($unit3));
        $this->assertFalse($unit1->equals($unit4));
        $this->assertTrue($unit4->equals($unit5));
    }

    public function test_handles_special_units()
    {
        $units = ['Н', 'Дж', 'с', 'В', 'А', 'Ом', '°C', '%'];

        foreach ($units as $unitValue) {
            $unit = FilterUnit::fromString($unitValue);
            $this->assertEquals($unitValue, $unit->getValue());
            $this->assertFalse($unit->isEmpty());
        }
    }
}
