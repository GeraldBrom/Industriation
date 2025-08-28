<?php

namespace App\Domain\Orders\Domain\Entities;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\OrderItemFactory::new();
    }

    protected $fillable = [
        'order_id',
        'product_id',
        'product_sku',
        'product_name',
        'product_description',
        'product_image_url',
        'quantity',
        'unit_price',
        'total_price',
        'product_attributes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'product_attributes' => 'array',
    ];



    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function calculateTotalPrice(): void
    {
        $this->total_price = $this->unit_price * $this->quantity;
    }

    public function updateQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero');
        }

        $this->quantity = $quantity;
        $this->calculateTotalPrice();
    }

    public function getFormattedUnitPrice(): string
    {
        return number_format($this->unit_price, 2, ',', ' ') . ' ₽';
    }

    public function getFormattedTotalPrice(): string
    {
        return number_format($this->total_price, 2, ',', ' ') . ' ₽';
    }

    public function getProductAttributeValue(string $key): mixed
    {
        return $this->product_attributes[$key] ?? null;
    }

    public function hasProductAttribute(string $key): bool
    {
        return isset($this->product_attributes[$key]);
    }

    public static function createFromCartItem($cartItem, Product $product): self
    {
        $orderItem = new static();
        
        $orderItem->product_id = $product->id;
        $orderItem->product_sku = $product->sku;
        $orderItem->product_name = $product->name;
        $orderItem->product_description = $product->description;
        $orderItem->product_image_url = $product->getImageUrl();
        $orderItem->quantity = $cartItem->quantity;
        $orderItem->unit_price = $product->price;
        $orderItem->product_attributes = $product->getAttributesSnapshot();
        
        $orderItem->calculateTotalPrice();
        
        return $orderItem;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($orderItem) {
            if ($orderItem->unit_price && $orderItem->quantity) {
                $orderItem->calculateTotalPrice();
            }
        });

        static::updating(function ($orderItem) {
            if ($orderItem->isDirty(['unit_price', 'quantity'])) {
                $orderItem->calculateTotalPrice();
            }
        });
    }
}