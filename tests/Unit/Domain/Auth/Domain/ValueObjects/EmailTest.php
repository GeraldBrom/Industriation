<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Auth\Domain\ValueObjects;

use App\Domain\Auth\Domain\ValueObjects\Email;
use InvalidArgumentException;
use Tests\TestCase;

class EmailTest extends TestCase
{
    public function test_создание_валидного_email()
    {
        $email = new Email('test@example.com');

        $this->assertEquals('test@example.com', $email->getValue());
        $this->assertEquals('example.com', $email->getDomain());
        $this->assertEquals('test', $email->getLocalPart());
    }

    public function test_приведение_к_нижнему_регистру()
    {
        $email = new Email('TEST@EXAMPLE.COM');

        $this->assertEquals('test@example.com', $email->getValue());
    }

    public function test_удаление_пробелов()
    {
        $email = new Email('  test@example.com  ');

        $this->assertEquals('test@example.com', $email->getValue());
    }

    public function test_пустой_email_вызывает_исключение()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Email не может быть пустым');

        new Email('');
    }

    public function test_некорректный_формат_вызывает_исключение()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Некорректный формат email');

        new Email('invalid-email');
    }

    public function test_слишком_длинный_email_вызывает_исключение()
    {
        $longEmail = str_repeat('a', 250) . '@example.com';
        
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Email не может быть длиннее 255 символов');

        new Email($longEmail);
    }

    public function test_equals_сравнивает_email()
    {
        $email1 = new Email('test@example.com');
        $email2 = new Email('test@example.com');
        $email3 = new Email('other@example.com');

        $this->assertTrue($email1->equals($email2));
        $this->assertFalse($email1->equals($email3));
    }

    public function test_toString_возвращает_значение()
    {
        $email = new Email('test@example.com');

        $this->assertEquals('test@example.com', (string) $email);
    }
}