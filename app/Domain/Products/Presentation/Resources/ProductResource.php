<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Resources;

use App\Models\Product;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'sale_price' => $product->sale_price,
            'sku' => $product->sku,
            'stock_quantity' => $product->stock_quantity,
            'is_active' => $product->is_active,
            'is_featured' => $product->is_featured,
            'category_id' => $product->category_id,
            'images' => $this->formatImages($product->images ?? []),
            'rating' => $product->rating,
            'reviews_count' => $product->getReviewsCount(),
            'created_at' => $product->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updated_at' => $product->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    private function formatImages(array $images): array
    {
        return array_map(function ($image) {
            if (is_array($image)) {
                return $image;
            }
            
            // Если изображение передано как строка URL
            return [
                'url' => $image,
                'alt' => '',
                'is_primary' => false,
            ];
        }, $images);
    }
} 