<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\Domain\Products\Domain\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_can_create_money_with_valid_amount(): void
    {
        $money = new Money(100.50, 'RUB');
        
        $this->assertEquals(100.50, $money->getAmount());
        $this->assertEquals('RUB', $money->getCurrency());
    }

    public function test_throws_exception_for_negative_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Сумма не может быть отрицательной');
        
        new Money(-10.0);
    }

    public function test_throws_exception_for_empty_currency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Валюта не может быть пустой');
        
        new Money(100, '');
    }

    public function test_defaults_to_rub_currency(): void
    {
        $money = new Money(100);
        
        $this->assertEquals('RUB', $money->getCurrency());
    }

    public function test_can_add_money_with_same_currency(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(50, 'RUB');
        
        $result = $money1->add($money2);
        
        $this->assertEquals(150, $result->getAmount());
        $this->assertEquals('RUB', $result->getCurrency());
    }

    public function test_throws_exception_when_adding_different_currencies(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(50, 'USD');
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Нельзя складывать суммы в разных валютах');
        
        $money1->add($money2);
    }

    public function test_can_subtract_money_with_same_currency(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(30, 'RUB');
        
        $result = $money1->subtract($money2);
        
        $this->assertEquals(70, $result->getAmount());
        $this->assertEquals('RUB', $result->getCurrency());
    }

    public function test_throws_exception_when_subtracting_different_currencies(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(50, 'USD');
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Нельзя вычитать суммы в разных валютах');
        
        $money1->subtract($money2);
    }

    public function test_can_multiply_money(): void
    {
        $money = new Money(100, 'RUB');
        
        $result = $money->multiply(2.5);
        
        $this->assertEquals(250, $result->getAmount());
        $this->assertEquals('RUB', $result->getCurrency());
    }

    public function test_can_compare_money_amounts(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(50, 'RUB');
        $money3 = new Money(150, 'RUB');
        
        $this->assertTrue($money1->isGreaterThan($money2));
        $this->assertFalse($money1->isGreaterThan($money3));
        
        $this->assertTrue($money2->isLessThan($money1));
        $this->assertFalse($money3->isLessThan($money1));
    }

    public function test_throws_exception_when_comparing_different_currencies(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(50, 'USD');
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Нельзя сравнивать суммы в разных валютах');
        
        $money1->isGreaterThan($money2);
    }

    public function test_equals_returns_true_for_same_amounts_and_currencies(): void
    {
        $money1 = new Money(100, 'RUB');
        $money2 = new Money(100, 'RUB');
        $money3 = new Money(100, 'USD');
        $money4 = new Money(200, 'RUB');
        
        $this->assertTrue($money1->equals($money2));
        $this->assertFalse($money1->equals($money3));
        $this->assertFalse($money1->equals($money4));
    }

    public function test_to_string_formats_correctly(): void
    {
        $money = new Money(1234.56, 'RUB');
        
        $this->assertEquals('1,234.56 RUB', (string) $money);
    }

    public function test_handles_zero_amount(): void
    {
        $money = new Money(0, 'RUB');
        
        $this->assertEquals(0, $money->getAmount());
        $this->assertEquals('0.00 RUB', (string) $money);
    }

    public function test_handles_very_small_amounts(): void
    {
        $money = new Money(0.01, 'RUB');
        
        $this->assertEquals(0.01, $money->getAmount());
        $this->assertEquals('0.01 RUB', (string) $money);
    }
} 