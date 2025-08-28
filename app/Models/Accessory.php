<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Accessory extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * Отношение к связям продуктов с аксессуарами
     */
    public function productAccessories(): HasMany
    {
        return $this->hasMany(ProductAccessory::class, 'accessory_id');
    }

    /**
     * Получить все продукты, которые связаны с этим аксессуаром
     */
    public function products(): HasMany
    {
        return $this->hasMany(ProductAccessory::class, 'accessory_id');
    }
}
