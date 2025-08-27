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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            
            // Запеченные данные товара на момент заказа
            $table->string('product_sku')->comment('Артикул товара');
            $table->string('product_name')->comment('Название товара на момент заказа');
            $table->text('product_description')->nullable()->comment('Описание товара');
            $table->string('product_image_url')->nullable()->comment('URL изображения товара');
            
            // Количество и цены
            $table->integer('quantity')->comment('Количество товара');
            $table->decimal('unit_price', 12, 2)->comment('Цена за единицу на момент заказа');
            $table->decimal('total_price', 15, 2)->comment('Общая стоимость позиции');
            
            // Запеченные атрибуты товара на момент заказа
            $table->json('product_attributes')->nullable()->comment('Атрибуты товара на момент заказа');
            
            $table->timestamps();
            
            // Индексы
            $table->index('order_id');
            $table->index('product_id');
            $table->index(['order_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
