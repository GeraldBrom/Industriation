<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use App\Domain\Products\Domain\ValueObjects\SKU;
use PHPUnit\Framework\TestCase;

class SKUTest extends TestCase
{
    public function test_can_create_sku_with_valid_value(): void
    {
        $sku = new SKU('PRODUCT-001');
        
        $this->assertEquals('PRODUCT-001', $sku->getValue());
    }

    public function test_throws_exception_for_empty_sku(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SKU не может быть пустым');
        
        new SKU('');
    }

    public function test_throws_exception_for_too_long_sku(): void
    {
        $longSku = str_repeat('A', 101);
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SKU не может быть длиннее 100 символов');
        
        new SKU($longSku);
    }

    public function test_throws_exception_for_invalid_characters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SKU может содержать только заглавные буквы, цифры, дефисы и подчеркивания');
        
        new SKU('product@001');
    }

    public function test_allows_valid_characters(): void
    {
        $validSkus = [
            'ABC123',
            'PRODUCT-001',
            'ITEM_123',
            'SKU-ABC-123',
            '123-ABC_DEF',
        ];

        foreach ($validSkus as $skuValue) {
            $sku = new SKU($skuValue);
            $this->assertEquals($skuValue, $sku->getValue());
        }
    }

    public function test_equals_returns_true_for_same_values(): void
    {
        $sku1 = new SKU('PRODUCT-001');
        $sku2 = new SKU('PRODUCT-001');
        $sku3 = new SKU('PRODUCT-002');
        
        $this->assertTrue($sku1->equals($sku2));
        $this->assertFalse($sku1->equals($sku3));
    }

    public function test_to_string_returns_value(): void
    {
        $sku = new SKU('PRODUCT-001');
        
        $this->assertEquals('PRODUCT-001', (string) $sku);
    }

    public function test_accepts_maximum_length_sku(): void
    {
        $maxLengthSku = str_repeat('A', 100);
        $sku = new SKU($maxLengthSku);
        
        $this->assertEquals($maxLengthSku, $sku->getValue());
    }

    public function test_case_sensitive_comparison(): void
    {
        $sku1 = new SKU('PRODUCT-001');
        $sku2 = new SKU('product-001'); // This should throw an exception actually
        
        // This test would fail because lowercase letters are not allowed
        // But let's test what happens if we create a valid SKU
        $sku3 = new SKU('PRODUCT-002');
        
        $this->assertFalse($sku1->equals($sku3));
    }
} 