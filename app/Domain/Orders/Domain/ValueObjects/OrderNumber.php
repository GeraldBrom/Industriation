<?php

namespace App\Domain\Orders\Domain\ValueObjects;

use InvalidArgumentException;

class OrderNumber
{
    private string $value;

    public function __construct(string $value)
    {
        $this->validate($value);
        $this->value = $value;
    }

    public static function generate(): self
    {
        $timestamp = now()->format('ymd');
        $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        return new self("IND-{$timestamp}-{$random}");
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $value): void
    {
        if (empty($value)) {
            throw new InvalidArgumentException('Order number cannot be empty');
        }

        if (strlen($value) < 3 || strlen($value) > 50) {
            throw new InvalidArgumentException('Order number must be between 3 and 50 characters');
        }
    }

    public function equals(OrderNumber $other): bool
    {
        return $this->value === $other->value;
    }
}