<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use App\Models\Compare;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompareApplicationService
{
    /**
     * Получить сравнение пользователя
     */
    public function getUserCompare(int $userId): array
    {
        try {
            $compareItems = Compare::where('user_id', $userId)
                ->with(['product' => function ($query) {
                    $query->select([
                        'id', 'name', 'sku', 'price', 'quantity',
                        'main_image', 'manufacturer_id'
                    ])->with(['manufacturer:id,name']);
                }])
                ->get();

            $products = $compareItems->map(function ($item) {
                return [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'price' => $item->product->price,
                    'quantity' => $item->product->quantity,
                    'main_image' => $item->product->main_image,
                    'manufacturer' => $item->product->manufacturer?->name,
                    'added_at' => $item->created_at->toISOString(),
                ];
            });

            return [
                'success' => true,
                'products' => $products,
                'count' => $compareItems->count()
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при получении сравнения пользователя', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'products' => [],
                'count' => 0,
                'message' => 'Ошибка при получении сравнения'
            ];
        }
    }

    /**
     * Добавить товар в сравнение
     */
    public function addToCompare(int $userId, int $productId): array
    {
        try {
            // Проверяем, существует ли товар
            $product = Product::find($productId);
            if (!$product) {
                return [
                    'success' => false,
                    'message' => 'Товар не найден'
                ];
            }

            // Проверяем, не добавлен ли уже товар в сравнение
            $existingItem = Compare::where('user_id', $userId)
                ->where('product_id', $productId)
                ->first();

            if ($existingItem) {
                return [
                    'success' => false,
                    'message' => 'Товар уже добавлен в сравнение'
                ];
            }

            // Проверяем лимит товаров в сравнении (максимум 10)
            $compareCount = Compare::where('user_id', $userId)->count();
            if ($compareCount >= 10) {
                return [
                    'success' => false,
                    'message' => 'Можно сравнивать максимум 10 товаров'
                ];
            }

            // Добавляем товар в сравнение
            Compare::create([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            return [
                'success' => true,
                'message' => 'Товар добавлен в сравнение'
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при добавлении товара в сравнение', [
                'user_id' => $userId,
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при добавлении товара в сравнение'
            ];
        }
    }

    /**
     * Удалить товар из сравнения
     */
    public function removeFromCompare(int $userId, int $productId): array
    {
        try {
            $deleted = Compare::where('user_id', $userId)
                ->where('product_id', $productId)
                ->delete();

            if ($deleted) {
                return [
                    'success' => true,
                    'message' => 'Товар удален из сравнения'
                ];
            }

            return [
                'success' => false,
                'message' => 'Товар не найден в сравнении'
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при удалении товара из сравнения', [
                'user_id' => $userId,
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при удалении товара из сравнения'
            ];
        }
    }

    /**
     * Объединить гостевое сравнение с пользовательским
     */
    public function mergeGuestCompare(int $userId, array $guestProductIds): array
    {
        try {
            DB::beginTransaction();

            $addedCount = 0;
            $skippedCount = 0;
            $errors = [];

            // Получаем текущее количество товаров в сравнении
            $currentCount = Compare::where('user_id', $userId)->count();

            foreach ($guestProductIds as $productId) {
                // Проверяем лимит
                if ($currentCount + $addedCount >= 10) {
                    $errors[] = "Достигнут лимит в 10 товаров для сравнения";
                    break;
                }

                // Проверяем, существует ли товар
                if (!Product::find($productId)) {
                    $skippedCount++;
                    continue;
                }

                // Проверяем, не добавлен ли уже товар
                $exists = Compare::where('user_id', $userId)
                    ->where('product_id', $productId)
                    ->exists();

                if (!$exists) {
                    Compare::create([
                        'user_id' => $userId,
                        'product_id' => $productId,
                    ]);
                    $addedCount++;
                } else {
                    $skippedCount++;
                }
            }

            DB::commit();

            return [
                'success' => true,
                'message' => "Объединение завершено. Добавлено: {$addedCount}, пропущено: {$skippedCount}",
                'added_count' => $addedCount,
                'skipped_count' => $skippedCount,
                'errors' => $errors
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Ошибка при объединении гостевого сравнения', [
                'user_id' => $userId,
                'guest_products' => $guestProductIds,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Ошибка при объединении сравнения'
            ];
        }
    }

    /**
     * Получить товары по ID для гостевого сравнения
     */
    public function getProductsByIds(array $productIds): array
    {
        try {
            $products = Product::whereIn('id', $productIds)
                ->select([
                    'id', 'name', 'sku', 'price', 'quantity',
                    'main_image', 'manufacturer_id'
                ])
                ->with([
                    'manufacturer:id,name',
                    'categories:id,name',
                    'attributeValues.attribute.attributeGroup:id,name,order_index'
                ])
                ->get();

            // Проверяем, что все товары имеют категории
            $productsWithoutCategories = $products->filter(function ($product) {
                return $product->categories->isEmpty();
            });

            if ($productsWithoutCategories->isNotEmpty()) {
                return [
                    'success' => false,
                    'message' => 'Товары для сравнения не найдены'
                ];
            }

            // Группируем товары по категориям
            $categories = [];

            foreach ($products as $product) {
                $productCategories = $product->categories;

                // Группируем по категориям
                foreach ($productCategories as $category) {
                    $categoryKey = $category->id;
                    if (!isset($categories[$categoryKey])) {
                        $categories[$categoryKey] = [
                            'id' => $category->id,
                            'name' => $category->name,
                            'products' => []
                        ];
                    }
                    $categories[$categoryKey]['products'][] = $this->formatProductForCompare($product);
                }
            }

            return [
                'success' => true,
                'data' => [
                    'categories' => array_values($categories)
                ]
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при получении товаров по ID', [
                'product_ids' => $productIds,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'data' => [
                    'categories' => []
                ],
                'message' => 'Ошибка при получении товаров'
            ];
        }
    }

    /**
     * Форматировать товар для сравнения
     */
    private function formatProductForCompare(Product $product): array
    {
        // Группируем атрибуты по группам
        $attributeGroups = [];

        foreach ($product->attributeValues as $attributeValue) {
            $attribute = $attributeValue->attribute;
            $group = $attribute->attributeGroup;

            if (!$group) continue;

            $groupId = $group->id;
            $groupName = $group->name;
            $groupOrderIndex = $group->order_index ?? 0;

            if (!isset($attributeGroups[$groupId])) {
                $attributeGroups[$groupId] = [
                    'id' => $groupId,
                    'name' => $groupName,
                    'order_index' => $groupOrderIndex,
                    'attributes' => []
                ];
            }

            $attributeGroups[$groupId]['attributes'][] = [
                'id' => $attribute->id,
                'name' => $attribute->name,
                'display_name' => $attribute->display_name ?? $attribute->name,
                'type' => $attribute->type,
                'unit' => $attribute->unit,
                'value' => $attributeValue->getDisplayValue(),
                'value_from' => $attributeValue->value_from,
                'value_to' => $attributeValue->value_to
            ];
        }

        // Сортируем группы атрибутов по order_index
        uasort($attributeGroups, function ($a, $b) {
            return $a['order_index'] <=> $b['order_index'];
        });

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'price' => $product->price,
            'quantity' => $product->quantity,
            'main_image' => $product->main_image,
            'manufacturer' => [
                'id' => $product->manufacturer?->id,
                'name' => $product->manufacturer?->name
            ],
            'attribute_groups' => array_values($attributeGroups)
        ];
    }
}
