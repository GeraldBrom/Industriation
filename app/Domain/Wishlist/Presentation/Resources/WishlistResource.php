<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishlistResource extends JsonResource
{
    /**
     * Преобразовать ресурс в массив
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'],
            'slug' => $this->resource['slug'],
            'price' => $this->resource['price'],
            'old_price' => $this->resource['old_price'],
            'image' => $this->resource['image'],
            'in_stock' => $this->resource['in_stock'],
            'added_to_wishlist_at' => $this->resource['added_to_wishlist_at'],
        ];
    }
}
