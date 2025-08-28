<?php

namespace App\Domain\Orders\Presentation\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => [
                'code' => $this->status->value,
                'label' => $this->status->getLabel(),
                'color' => $this->status->getColor(),
                'is_completed' => $this->status->isCompleted(),
                'is_active' => $this->status->isActive(),
            ],
            
            'customer' => [
                'inn' => $this->customer_inn,
                'kpp' => $this->customer_kpp,
                'first_name' => $this->customer_first_name,
                'last_name' => $this->customer_last_name,
                'full_name' => $this->getFullCustomerName(),
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
                'is_legal_entity' => !empty($this->customer_inn),
            ],
            
            'delivery' => [
                'type' => [
                    'code' => $this->delivery_type->value,
                    'label' => $this->delivery_type->getLabel(),
                    'description' => $this->delivery_type->getDescription(),
                ],
                'city' => $this->delivery_city,
                'address' => $this->delivery_address,
                'cost' => [
                    'amount' => $this->delivery_cost,
                    'formatted' => number_format($this->delivery_cost, 0, ',', ' ') . ' ₽',
                ],
            ],
            
            'financial' => [
                'subtotal' => [
                    'amount' => $this->subtotal,
                    'formatted' => number_format($this->subtotal, 0, ',', ' ') . ' ₽',
                ],
                'delivery_cost' => [
                    'amount' => $this->delivery_cost,
                    'formatted' => number_format($this->delivery_cost, 0, ',', ' ') . ' ₽',
                ],
                'total_amount' => [
                    'amount' => $this->total_amount,
                    'formatted' => number_format($this->total_amount, 0, ',', ' ') . ' ₽',
                ],
                'currency' => $this->currency,
            ],
            
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            
            'timestamps' => [
                'created_at' => $this->created_at?->toISOString(),
                'confirmed_at' => $this->confirmed_at?->toISOString(),
                'shipped_at' => $this->shipped_at?->toISOString(),
                'delivered_at' => $this->delivered_at?->toISOString(),
                'updated_at' => $this->updated_at?->toISOString(),
            ],
            
            'notes' => $this->notes,
            'user_id' => $this->user_id,
            'session_id' => $this->when(!auth()->user()?->isStaff(), $this->session_id),
            
            // Метаинформация для UI
            'meta' => [
                'can_confirm' => $this->status->canTransitionTo(\App\Domain\Orders\Domain\Enums\OrderStatus::CONFIRMED),
                'can_ship' => $this->status->canTransitionTo(\App\Domain\Orders\Domain\Enums\OrderStatus::SHIPPED),
                'can_deliver' => $this->status->canTransitionTo(\App\Domain\Orders\Domain\Enums\OrderStatus::DELIVERED),
                'can_cancel' => $this->status->canTransitionTo(\App\Domain\Orders\Domain\Enums\OrderStatus::CANCELLED),
                'can_refund' => $this->status->canTransitionTo(\App\Domain\Orders\Domain\Enums\OrderStatus::REFUNDED),
                'is_editable' => in_array($this->status, [
                    \App\Domain\Orders\Domain\Enums\OrderStatus::PENDING,
                    \App\Domain\Orders\Domain\Enums\OrderStatus::CONFIRMED
                ]),
            ],
        ];
    }
}