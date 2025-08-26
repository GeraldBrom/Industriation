<?php

namespace App\Domain\Cart\Presentation\Resources;

use App\Domain\Cart\Domain\Entities\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param CartItem $cartItem Domain entity
     */
    public function toArray(Request $request): array
    {
        /** @var CartItem $cartItem */
        $cartItem = $this->resource;
        
        // Load product data from database for display purposes
        $product = Product::find($cartItem->getProductId()->value());
        
        return [
            'id' => $cartItem->getId()?->value(),
            'product_id' => $cartItem->getProductId()->value(),
            'quantity' => $cartItem->getQuantity()->value(),
            'unit_price' => $cartItem->getUnitPrice()->getAmount(),
            'currency' => $cartItem->getUnitPrice()->getCurrency(),
            'total_price' => $cartItem->getTotalPrice()->getAmount(),
            'added_at' => $cartItem->getAddedAt()?->toISOString(),
            'updated_at' => $cartItem->getUpdatedAt()?->toISOString(),
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'main_image' => $product->main_image,
                'price' => $product->price,
            ] : null,
        ];
    }
}