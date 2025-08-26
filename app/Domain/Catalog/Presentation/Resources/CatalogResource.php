<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'categories' => CategoryResource::collection($this->resource['categories'] ?? []),
            'featured_products' => ProductResource::collection($this->resource['featured_products'] ?? []),
            'popular_categories' => CategoryResource::collection($this->resource['popular_categories'] ?? []),
            'stats' => [
                'total_products' => $this->resource['stats']['total_products'] ?? 0,
                'total_categories' => $this->resource['stats']['total_categories'] ?? 0,
                'active_categories' => $this->resource['stats']['active_categories'] ?? 0,
            ],
        ];
    }
}
