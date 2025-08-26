<?php

namespace App\Domain\Cart\Domain\Exceptions;

class InvalidQuantityException extends CartDomainException
{
    public function __construct(string $message = 'Quantity cannot be negative')
    {
        parent::__construct($message);
    }
}
