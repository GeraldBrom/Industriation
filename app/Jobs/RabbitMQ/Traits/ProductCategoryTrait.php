<?php

namespace App\Jobs\RabbitMQ\Traits;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategory;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Трейт для работы с категориями продуктов
 */
trait ProductCategoryTrait
{
    /**
     * Обработка категорий продукта
     */
    protected function handleProductCategories(Product $product): void
    {
        // Проверяем есть ли категории в данных события
        if (! isset($this->eventData['categories']) || ! is_array($this->eventData['categories']) || empty($this->eventData['categories'])) {
            return;
        }

        try {
            // Удаляем существующие связи при обновлении
            if ($this->eventType === 'updated') {
                ProductCategory::where('product_id', $product->id)->delete();
            }

            $categories = $this->eventData['categories'];

            foreach ($categories as $categoryData) {
                if (! $this->validateCategoryData($categoryData)) {
                    continue;
                }

                // Проверяем существование категории с кэшированием
                if (! $this->categoryExists($categoryData['id'])) {
                    if (! $this->quiet) {
                        Log::warning('Category not found, skipping', [
                            'product_id' => $product->id,
                            'category_id' => $categoryData['id'],
                        ]);
                    }

                    continue;
                }

                // Создаём или обновляем связь продукт-категория
                ProductCategory::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'category_id' => $categoryData['id'],
                    ],
                    [
                        'external_category_id' => $categoryData['external_category_id'] ?? null,
                        'is_primary' => $categoryData['is_primary'] ?? false,
                        'sort_order' => $categoryData['sort_order'] ?? 0,
                    ]
                );
            }

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product categories processed', [
                    'product_id' => $product->id,
                    'categories_count' => count($categories),
                ]);
            }

        } catch (Exception $e) {
            Log::error('Failed to process product categories', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
                'categories_sample' => array_slice($this->eventData['categories'] ?? [], 0, 3),
            ]);
        }
    }

    /**
     * Проверка существования категории с кэшированием
     */
    protected function categoryExists(int $categoryId): bool
    {
        if (! isset(self::$existingCategories[$categoryId])) {
            self::$existingCategories[$categoryId] = Category::where('id', $categoryId)->exists();
        }

        return self::$existingCategories[$categoryId];
    }
}
