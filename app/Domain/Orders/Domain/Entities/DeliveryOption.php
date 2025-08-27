<?php

namespace App\Domain\Orders\Domain\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'price',
        'requires_city',
        'requires_address',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'requires_city' => 'boolean',
        'requires_address' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function requiresLocationFields(): bool
    {
        return $this->requires_city || $this->requires_address;
    }

    public static function getByCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }

    public static function getActiveOptions()
    {
        return static::active()->ordered()->get();
    }

    public function getFormattedPrice(): string
    {
        if ($this->price == 0) {
            return 'Бесплатно';
        }

        return number_format($this->price, 0, ',', ' ') . ' ₽';
    }
}