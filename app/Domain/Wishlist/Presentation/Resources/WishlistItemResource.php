<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishlistItemResource extends JsonResource
{
    /**
     * Преобразовать ресурс в массив
     */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->resource['product_id'],
            'added_at' => $this->resource['created_at'],
        ];
    }
}
