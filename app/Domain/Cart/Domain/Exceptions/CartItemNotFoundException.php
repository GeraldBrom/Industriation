<?php

namespace App\Domain\Cart\Domain\Exceptions;

class CartItemNotFoundException extends CartDomainException
{
    public function __construct(string $message = 'Item not found in cart')
    {
        parent::__construct($message);
    }
}
