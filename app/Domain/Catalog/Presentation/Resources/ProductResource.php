<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'sku' => $this->sku,
            'price' => [
                'amount' => $this->price,
                'currency' => 'RUB',
                'formatted' => number_format((float)$this->price, 0, ',', ' ').' ₽',
            ],
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'url' => $image->url,
                        'alt' => $image->alt,
                        'is_main' => $image->is_main,
                    ];
                });
            }),
            'categories' => $this->whenLoaded('categories', function () {
                return CategoryResource::collection($this->categories);
            }),
            'manufacturer' => $this->whenLoaded('manufacturer', function () {
                return [
                    'id' => $this->manufacturer->id,
                    'name' => $this->manufacturer->name,
                    'slug' => $this->manufacturer->slug,
                ];
            }),
            'attributes' => $this->whenLoaded('attributeValues', function () {
                return $this->attributeValues->map(function ($attributeValue) {
                    return [
                        'name' => $attributeValue->attribute->name,
                        'value' => $attributeValue->value,
                        'value_to' => $attributeValue->value_to,
                        'unit' => $attributeValue->attribute->unit,
                    ];
                });
            }),
            'stock' => [
                'quantity' => $this->stock_quantity,
                'in_stock' => $this->stock_quantity > 0,
                'status' => $this->stock_quantity > 0 ? 'in_stock' : 'out_of_stock',
            ],
            'status' => [
                'is_active' => $this->status,
                'is_featured' => $this->is_featured ?? false,
            ],
            'seo' => [
                'meta_title' => $this->meta_title,
                'meta_description' => $this->meta_description,
                'meta_keywords' => $this->meta_keywords,
            ],
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
