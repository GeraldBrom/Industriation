<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCompareResource extends JsonResource
{
    /**
     * Преобразовать ресурс в массив
     */
    public function toArray(Request $request): array
    {
        /** @var array $compareData */
        $compareData = $this->resource;

        // Товары теперь группируются по категориям
        return [
            'categories' => collect($compareData['categories'])->map(function ($category) {
                return [
                    'id' => $category['id'],
                    'name' => $category['name'],
                    'products' => collect($category['products'])->map(function ($product) {
                        return [
                            'id' => $product['id'],
                            'name' => $product['name'],
                            'sku' => $product['sku'],
                            'price' => $product['price'],
                            'main_image' => $product['main_image'],
                            'quantity' => $product['quantity'],
                            'manufacturer' => $product['manufacturer'],
                            'attribute_groups' => collect($product['attribute_groups'])->map(function ($group) {
                                return [
                                    'id' => $group['id'],
                                    'name' => $group['name'],
                                    'order_index' => $group['order_index'],
                                    'attributes' => collect($group['attributes'])->map(function ($attribute) {
                                        return [
                                            'id' => $attribute['id'],
                                            'name' => $attribute['name'],
                                            'display_name' => $attribute['display_name'],
                                            'type' => $attribute['type'],
                                            'unit' => $attribute['unit'],
                                            'value' => $attribute['value'],
                                            'value_from' => $attribute['value_from'],
                                            'value_to' => $attribute['value_to'],
                                        ];
                                    })->toArray(),
                                ];
                            })->toArray(),
                        ];
                    })->toArray(),
                ];
            })->toArray(),
        ];
    }
}
