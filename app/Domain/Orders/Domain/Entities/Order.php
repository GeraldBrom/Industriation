<?php

namespace App\Domain\Orders\Domain\Entities;

use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Domain\ValueObjects\CustomerInfo;
use App\Domain\Orders\Domain\ValueObjects\OrderNumber;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Order extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return OrderFactory::new();
    }

    protected $fillable = [
        'order_number',
        'user_id',
        'session_id',
        'customer_inn',
        'customer_kpp',
        'customer_first_name',
        'customer_last_name',
        'customer_phone',
        'customer_email',
        'delivery_type',
        'delivery_city',
        'delivery_address',
        'subtotal',
        'delivery_cost',
        'total_amount',
        'currency',
        'status',
        'confirmed_at',
        'shipped_at',
        'delivered_at',
        'notes',
        'cart_snapshot',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'delivery_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'status' => OrderStatus::class,
        'delivery_type' => DeliveryType::class,
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cart_snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getCustomerInfo(): CustomerInfo
    {
        return new CustomerInfo(
            $this->customer_inn,
            $this->customer_kpp,
            $this->customer_first_name,
            $this->customer_last_name,
            $this->customer_phone,
            $this->customer_email
        );
    }

    public function getOrderNumber(): OrderNumber
    {
        return new OrderNumber($this->order_number);
    }

    public function updateStatus(OrderStatus $newStatus): bool
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            return false;
        }

        $this->status = $newStatus;
        $this->updateStatusTimestamp($newStatus);
        
        return $this->save();
    }

    private function updateStatusTimestamp(OrderStatus $status): void
    {
        match($status) {
            OrderStatus::CONFIRMED => $this->confirmed_at = now(),
            OrderStatus::SHIPPED => $this->shipped_at = now(),
            OrderStatus::DELIVERED => $this->delivered_at = now(),
            default => null,
        };
    }

    public function calculateTotal(): void
    {
        $this->total_amount = $this->subtotal + $this->delivery_cost;
    }

    public function confirm(): bool
    {
        return $this->updateStatus(OrderStatus::CONFIRMED);
    }

    public function ship(): bool
    {
        return $this->updateStatus(OrderStatus::SHIPPED);
    }

    public function deliver(): bool
    {
        return $this->updateStatus(OrderStatus::DELIVERED);
    }

    public function cancel(): bool
    {
        return $this->updateStatus(OrderStatus::CANCELLED);
    }

    public function refund(): bool
    {
        return $this->updateStatus(OrderStatus::REFUNDED);
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function getFullCustomerName(): string
    {
        return $this->customer_first_name . ' ' . $this->customer_last_name;
    }

    public function scopeByStatus($query, OrderStatus $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBySession($query, string $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            OrderStatus::PENDING,
            OrderStatus::CONFIRMED,
            OrderStatus::PROCESSING,
            OrderStatus::SHIPPED
        ]);
    }

    public function scopeCompleted($query)
    {
        return $query->whereIn('status', [
            OrderStatus::DELIVERED,
            OrderStatus::CANCELLED,
            OrderStatus::REFUNDED
        ]);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = OrderNumber::generate()->getValue();
            }
            
            if (empty($order->currency)) {
                $order->currency = 'RUB';
            }
        });
    }
}