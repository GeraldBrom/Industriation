<?php

namespace Tests\Unit\Domain\Cart\ValueObjects;

use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\Exceptions\InvalidQuantityException;
use PHPUnit\Framework\TestCase;

class QuantityTest extends TestCase
{
    public function test_can_create_valid_quantity()
    {
        $quantity = new Quantity(5);
        
        $this->assertEquals(5, $quantity->value());
        $this->assertFalse($quantity->isEmpty());
    }

    public function test_can_create_zero_quantity()
    {
        $quantity = new Quantity(0);
        
        $this->assertEquals(0, $quantity->value());
        $this->assertTrue($quantity->isEmpty());
    }

    public function test_cannot_create_negative_quantity()
    {
        $this->expectException(InvalidQuantityException::class);
        $this->expectExceptionMessage('Quantity cannot be negative');
        
        new Quantity(-1);
    }

    public function test_can_add_quantities()
    {
        $quantity1 = new Quantity(3);
        $quantity2 = new Quantity(2);
        
        $result = $quantity1->add($quantity2);
        
        $this->assertEquals(5, $result->value());
    }

    public function test_can_subtract_quantities()
    {
        $quantity1 = new Quantity(5);
        $quantity2 = new Quantity(2);
        
        $result = $quantity1->subtract($quantity2);
        
        $this->assertEquals(3, $result->value());
    }

    public function test_subtract_to_negative_returns_zero()
    {
        $quantity1 = new Quantity(2);
        $quantity2 = new Quantity(5);
        
        $result = $quantity1->subtract($quantity2);
        
        $this->assertEquals(0, $result->value());
        $this->assertTrue($result->isEmpty());
    }

    public function test_can_multiply_quantity()
    {
        $quantity = new Quantity(3);
        
        $result = $quantity->multiply(4);
        
        $this->assertEquals(12, $result->value());
    }

    public function test_cannot_multiply_by_negative()
    {
        $quantity = new Quantity(3);
        
        $this->expectException(InvalidQuantityException::class);
        $this->expectExceptionMessage('Multiplier cannot be negative');
        
        $quantity->multiply(-1);
    }

    public function test_can_compare_quantities()
    {
        $quantity1 = new Quantity(5);
        $quantity2 = new Quantity(5);
        $quantity3 = new Quantity(3);
        $quantity4 = new Quantity(7);
        
        $this->assertTrue($quantity1->equals($quantity2));
        $this->assertFalse($quantity1->equals($quantity3));
        
        $this->assertTrue($quantity1->greaterThan($quantity3));
        $this->assertFalse($quantity1->greaterThan($quantity4));
        
        $this->assertTrue($quantity3->lessThan($quantity1));
        $this->assertFalse($quantity4->lessThan($quantity1));
    }

    public function test_can_create_static_quantities()
    {
        $zero = Quantity::zero();
        $one = Quantity::one();
        $fromInt = Quantity::fromInt(10);
        
        $this->assertEquals(0, $zero->value());
        $this->assertEquals(1, $one->value());
        $this->assertEquals(10, $fromInt->value());
    }

    public function test_can_convert_to_string()
    {
        $quantity = new Quantity(5);
        
        $this->assertEquals('5', (string) $quantity);
    }
}