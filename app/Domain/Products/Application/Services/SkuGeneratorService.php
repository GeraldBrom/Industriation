<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

class SkuGeneratorService
{
    /**
     * Безопасная генерация SKU из данных продукта
     */
    public function generateSafeSku(array $productData): string
    {
        // 1. Используем существующий SKU если есть
        if (!empty($productData['sku'])) {
            return $productData['sku'];
        }

        // 2. Используем model как SKU (основной случай для CMS Public)
        if (!empty($productData['model'])) {
            return $productData['model'];
        }

        // 3. Используем model_manufacturer
        if (!empty($productData['model_manufacturer'])) {
            return $productData['model_manufacturer'];
        }

        // 4. Используем UPC
        if (!empty($productData['upc'])) {
            return 'UPC-' . $productData['upc'];
        }

        // 5. Генерируем на основе ID и названия
        $nameSlug = $this->generateSlug($productData['name'] ?? 'product');

        return 'SKU-' . $productData['id'] . '-' . $nameSlug;
    }

    /**
     * Генерация slug из строки
     */
    protected function generateSlug(string $text): string
    {
        // Транслитерация и очистка
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', $text);
        $text = trim($text, '-');

        return substr($text, 0, 50); // Ограничиваем длину
    }
}
