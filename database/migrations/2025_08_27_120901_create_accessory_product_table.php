<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('accessory_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accessory_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('accessory_product_id');
            $table->timestamps();
            $table->softDeletes();
            
            // Индексы для оптимизации запросов
            $table->index(['accessory_id', 'product_id']);
            $table->index(['product_id', 'accessory_id']);
            $table->index('accessory_product_id');
            
            // Уникальный индекс для предотвращения дублирования связей
            $table->unique(['accessory_id', 'product_id', 'accessory_product_id'], 'accessory_product_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accessory_product');
    }
};
