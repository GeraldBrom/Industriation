<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAccessory extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Название таблицы
     */
    protected $table = 'product_accessory';

    /**
     * Включаем timestamps для created_at и updated_at
     */
    public $timestamps = true;

    /**
     * Поля, которые можно массово заполнять
     */
    protected $fillable = [
        'accessory_id',
        'product_id',
        'products',
    ];

    /**
     * Поля, которые должны быть приведены к определенным типам
     */
    protected $casts = [
        'accessory_id' => 'integer',
        'product_id' => 'integer',
        'products' => 'array',
    ];

    /**
     * Отношение к аксессуару
     */
    public function accessory(): BelongsTo
    {
        return $this->belongsTo(Accessory::class, 'accessory_id');
    }

    /**
     * Отношение к продукту
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}