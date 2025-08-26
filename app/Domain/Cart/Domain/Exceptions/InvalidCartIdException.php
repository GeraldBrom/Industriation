<?php

namespace App\Domain\Cart\Domain\Exceptions;

class InvalidCartIdException extends CartDomainException
{
    public function __construct(string $message = 'Cart ID must be positive integer')
    {
        parent::__construct($message);
    }
}
