<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

class Money
{
    public function __construct(
        private readonly float $amount,
        private readonly string $currency = 'RUB'
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Сумма не может быть отрицательной');
        }
        
        if (empty($currency)) {
            throw new \InvalidArgumentException('Валюта не может быть пустой');
        }
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public static function fromAmount(float $amount, string $currency = 'RUB'): self
    {
        return new self($amount, $currency);
    }

    public function equals(Money $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function add(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Нельзя складывать суммы в разных валютах');
        }
        
        return new Money($this->amount + $other->amount, $this->currency);
    }

    public function subtract(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Нельзя вычитать суммы в разных валютах');
        }
        
        return new Money($this->amount - $other->amount, $this->currency);
    }

    public function multiply(float $multiplier): Money
    {
        return new Money($this->amount * $multiplier, $this->currency);
    }

    public function isGreaterThan(Money $other): bool
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Нельзя сравнивать суммы в разных валютах');
        }
        
        return $this->amount > $other->amount;
    }

    public function isLessThan(Money $other): bool
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Нельзя сравнивать суммы в разных валютах');
        }
        
        return $this->amount < $other->amount;
    }

    public function __toString(): string
    {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }
} 