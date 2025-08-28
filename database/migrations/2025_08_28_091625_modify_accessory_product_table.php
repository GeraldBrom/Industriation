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
        // Полностью удаляем старую таблицу
        Schema::dropIfExists('accessory_product');

        // Создаем новую таблицу с нуля
        Schema::create('product_accessory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accessory_id');
            $table->unsignedBigInteger('product_id');
            $table->json('products');
            $table->timestamps();
            $table->softDeletes();

            // Создаем индексы
            $table->index('accessory_id');
            $table->index('product_id');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем новую таблицу
        Schema::dropIfExists('product_accessory');

        // Восстанавливаем старую таблицу
        Schema::create('accessory_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accessory_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('accessory_product_id');
            $table->timestamps();
            $table->softDeletes();

            // Восстанавливаем старые индексы
            $table->index(['accessory_id', 'product_id']);
            $table->index(['product_id', 'accessory_id']);
            $table->index('accessory_product_id');
            $table->unique(['accessory_id', 'product_id', 'accessory_product_id'], 'accessory_product_unique');

            // Внешние ключи
            $table->foreign('accessory_id')->references('id')->on('accessories')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }
};
