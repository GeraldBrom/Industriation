<?php

namespace App\Domain\Cart\Domain\Exceptions;

class InvalidSessionIdException extends CartDomainException
{
    public function __construct(string $message = 'Session ID cannot be empty and must be at least 10 characters long')
    {
        parent::__construct($message);
    }
}
