<?php

namespace App\Domain\Orders\Presentation\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            
            'product' => [
                'sku' => $this->product_sku,
                'name' => $this->product_name,
                'description' => $this->product_description,
                'image_url' => $this->product_image_url,
                'attributes' => $this->product_attributes,
            ],
            
            'quantity' => $this->quantity,
            
            'pricing' => [
                'unit_price' => [
                    'amount' => $this->unit_price,
                    'formatted' => $this->getFormattedUnitPrice(),
                ],
                'total_price' => [
                    'amount' => $this->total_price,
                    'formatted' => $this->getFormattedTotalPrice(),
                ],
            ],
            
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}