<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Accessory extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * Связь многие-ко-многим с продуктами через pivot таблицу
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'accessory_product', 'accessory_id', 'product_id')
            ->withPivot(['accessory_product_id'])
            ->withTimestamps();
    }

    /**
     * Прямая связь с записями в pivot таблице
     */
    public function accessoryProducts(): HasMany
    {
        return $this->hasMany(AccessoryProduct::class, 'accessory_id', 'id');
    }
}
