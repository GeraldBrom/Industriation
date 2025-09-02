<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Resources;

use App\Models\Product;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'sku_org' => $product->sku_org,
            'upc' => $product->upc,
            'vat_rate' => $product->vat_rate,
            'price' => (int) $product->price,
            'main_image' => $product->main_image,
            'quantity' => $product->quantity,
            'quantity_remote' => $product->quantity_remote,
            'quantity_days' => $product->quantity_days,
            'is_active' => $product->is_active,
            'is_featured' => $product->is_featured,
            'views_count' => $product->views_count,
            'sales_count' => $product->sales_count,
            'sort_order' => $product->sort_order,
            'category_id' => $product->category_id,
            'manufacturer_id' => $product->manufacturer_id,
            'series_id' => $product->series_id,
            'analogs' => ProductAnalogResource::collection($product->analogs ?? collect()),
            'created_at' => $product->created_at->format('Y-m-d\TH:i:s\Z'),
            'updated_at' => $product->updated_at->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    private function formatImages(array $images): array
    {
        if (empty($images)) {
            return [];
        }

        // Если images - это массив строк, возвращаем как есть
        if (is_string($images[0] ?? null)) {
            return $images;
        }

        // Если images - это массив объектов/массивов, извлекаем URL
        return array_map(function ($image) {
            if (is_array($image)) {
                return $image['url'] ?? $image['path'] ?? $image;
            }

            return $image;
        }, $images);
    }
}
