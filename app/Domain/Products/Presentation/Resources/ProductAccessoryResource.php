<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Resources;

use App\Models\Product;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductAccessoryResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->sku, // Используем sku как slug
            'price' => (int) $product->price,
            'main_image' => $product->main_image,
            'manufacturer' => $product->manufacturer ? [
                'id' => $product->manufacturer->id,
                'name' => $product->manufacturer->name,
            ] : null,
        ];
    }
}
