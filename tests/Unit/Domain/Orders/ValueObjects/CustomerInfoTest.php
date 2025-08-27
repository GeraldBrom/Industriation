<?php

namespace Tests\Unit\Domain\Orders\ValueObjects;

use App\Domain\Orders\Domain\ValueObjects\CustomerInfo;
use InvalidArgumentException;
use Tests\TestCase;

class CustomerInfoTest extends TestCase
{
    public function test_creates_customer_info_for_individual()
    {
        $customerInfo = new CustomerInfo(
            null,
            null,
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );

        $this->assertNull($customerInfo->getInn());
        $this->assertNull($customerInfo->getKpp());
        $this->assertEquals('Иван', $customerInfo->getFirstName());
        $this->assertEquals('Иванов', $customerInfo->getLastName());
        $this->assertEquals('Иван Иванов', $customerInfo->getFullName());
        $this->assertEquals('+79123456789', $customerInfo->getPhone());
        $this->assertEquals('ivan@example.com', $customerInfo->getEmail());
        $this->assertFalse($customerInfo->isLegalEntity());
    }

    public function test_creates_customer_info_for_legal_entity()
    {
        $customerInfo = new CustomerInfo(
            '1234567890',
            '123456789',
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@company.com'
        );

        $this->assertEquals('1234567890', $customerInfo->getInn());
        $this->assertEquals('123456789', $customerInfo->getKpp());
        $this->assertTrue($customerInfo->isLegalEntity());
    }

    public function test_validates_required_fields()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('First name is required');

        new CustomerInfo(
            null,
            null,
            '',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );
    }

    public function test_validates_email_format()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Valid email is required');

        new CustomerInfo(
            null,
            null,
            'Иван',
            'Иванов',
            '+79123456789',
            'invalid-email'
        );
    }

    public function test_validates_inn_format()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid INN format');

        new CustomerInfo(
            'invalid-inn',
            null,
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );
    }

    public function test_validates_kpp_format()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid KPP format');

        new CustomerInfo(
            '1234567890',
            'invalid-kpp',
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );
    }

    public function test_accepts_valid_inn_formats()
    {
        // 10-значный ИНН
        $customerInfo1 = new CustomerInfo(
            '1234567890',
            null,
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );
        $this->assertEquals('1234567890', $customerInfo1->getInn());

        // 12-значный ИНН
        $customerInfo2 = new CustomerInfo(
            '123456789012',
            null,
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );
        $this->assertEquals('123456789012', $customerInfo2->getInn());
    }

    public function test_converts_to_array()
    {
        $customerInfo = new CustomerInfo(
            '1234567890',
            '123456789',
            'Иван',
            'Иванов',
            '+79123456789',
            'ivan@example.com'
        );

        $array = $customerInfo->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('inn', $array);
        $this->assertArrayHasKey('kpp', $array);
        $this->assertArrayHasKey('first_name', $array);
        $this->assertArrayHasKey('last_name', $array);
        $this->assertArrayHasKey('full_name', $array);
        $this->assertArrayHasKey('phone', $array);
        $this->assertArrayHasKey('email', $array);
        $this->assertArrayHasKey('is_legal_entity', $array);

        $this->assertEquals('Иван Иванов', $array['full_name']);
        $this->assertTrue($array['is_legal_entity']);
    }
}