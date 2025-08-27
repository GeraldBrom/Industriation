<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAnalog extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * Основной товар
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Товар-аналог
     */
    public function analog(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'analog_id');
    }
}
