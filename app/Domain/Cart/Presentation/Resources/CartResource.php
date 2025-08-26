<?php

namespace App\Domain\Cart\Presentation\Resources;

use App\Domain\Cart\Domain\Entities\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Cart $cart Domain entity
     */
    public function toArray(Request $request): array
    {
        /** @var Cart $cart */
        $cart = $this->resource;
        
        return [
            'id' => $cart->getId()?->value(),
            'user_id' => $cart->getUserId(),
            'session_id' => $cart->getSessionId()?->value(),
            'items_count' => $cart->getTotalItemsCount(),
            'total_amount' => $cart->getTotalAmount()->getAmount(),
            'currency' => $cart->getTotalAmount()->getCurrency(),
            'is_empty' => $cart->isEmpty(),
            'items' => CartItemResource::collection($cart->getItems()),
            'created_at' => $cart->getCreatedAt()?->toISOString(),
            'updated_at' => $cart->getUpdatedAt()?->toISOString(),
            'expires_at' => $cart->getExpiresAt()?->toISOString(),
        ];
    }
}