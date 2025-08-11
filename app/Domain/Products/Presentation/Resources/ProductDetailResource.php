<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Resources;

use App\Domain\Products\Domain\Entities\Product;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->getId()->getValue(),
            'name' => $product->getName(),
            'slug' => $product->getSlug()->getValue(),
            'description' => $product->getDescription(),
            'price' => $product->getPrice()->getAmount(),
            'sale_price' => $product->getSalePrice()?->getAmount(),
            'sku' => $product->getSku()->getValue(),
            'stock_quantity' => $product->getStockQuantity(),
            'is_active' => $product->isActive(),
            'is_featured' => $product->isFeatured(),
            'category_id' => $product->getCategoryId(),
            'attributes' => $product->getAttributes()->toArray(),
            'specifications' => $product->getSpecifications()->toArray(),
            'images' => $this->formatImages($product->getImages()->toArray()),
            'rating' => $product->getRating(),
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