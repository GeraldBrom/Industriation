<?php

namespace Tests\Unit\Domain\Orders\ValueObjects;

use App\Domain\Orders\Domain\ValueObjects\OrderNumber;
use InvalidArgumentException;
use Tests\TestCase;

class OrderNumberTest extends TestCase
{
    public function test_creates_order_number_with_valid_value()
    {
        $orderNumber = new OrderNumber('IND-250827-0001');
        
        $this->assertEquals('IND-250827-0001', $orderNumber->getValue());
        $this->assertEquals('IND-250827-0001', (string) $orderNumber);
    }

    public function test_generates_order_number()
    {
        $orderNumber = OrderNumber::generate();
        
        $this->assertStringStartsWith('IND-', $orderNumber->getValue());
        $this->assertMatchesRegularExpression('/^IND-\d{6}-\d{4}$/', $orderNumber->getValue());
    }

    public function test_throws_exception_for_empty_value()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Order number cannot be empty');
        
        new OrderNumber('');
    }

    public function test_throws_exception_for_too_short_value()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Order number must be between 3 and 50 characters');
        
        new OrderNumber('12');
    }

    public function test_throws_exception_for_too_long_value()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Order number must be between 3 and 50 characters');
        
        new OrderNumber(str_repeat('A', 51));
    }

    public function test_compares_order_numbers()
    {
        $orderNumber1 = new OrderNumber('IND-250827-0001');
        $orderNumber2 = new OrderNumber('IND-250827-0001');
        $orderNumber3 = new OrderNumber('IND-250827-0002');
        
        $this->assertTrue($orderNumber1->equals($orderNumber2));
        $this->assertFalse($orderNumber1->equals($orderNumber3));
    }

    public function test_generated_order_numbers_are_unique()
    {
        $orderNumber1 = OrderNumber::generate();
        $orderNumber2 = OrderNumber::generate();
        
        $this->assertNotEquals($orderNumber1->getValue(), $orderNumber2->getValue());
    }
}