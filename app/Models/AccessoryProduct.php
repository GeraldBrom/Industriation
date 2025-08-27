<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessoryProduct extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Название таблицы
     */
    protected $table = 'accessory_product';

    /**
     * Поля, которые можно массово заполнять
     */
    protected $guarded = [];

    /**
     * Связь с аксессуаром
     */
    public function accessory(): BelongsTo
    {
        return $this->belongsTo(Accessory::class, 'accessory_id', 'id');
    }

    /**
     * Связь с основным продуктом
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    /**
     * Связь с продуктом-аксессуаром
     */
    public function accessoryProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'accessory_product_id', 'id');
    }
}
