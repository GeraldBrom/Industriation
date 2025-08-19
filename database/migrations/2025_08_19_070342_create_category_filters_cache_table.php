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
        Schema::create('category_filters_cache', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->comment('ID категории');
            $table->unsignedBigInteger('attribute_id')->comment('ID атрибута');
            $table->string('filter_value', 500)->comment('Значение фильтра');
            $table->integer('products_count')->default(0)->comment('Количество товаров с таким значением');
            $table->enum('value_type', ['text', 'number', 'range'])->default('text')->comment('Тип значения');
            $table->decimal('min_value', 15, 4)->nullable()->comment('Минимальное числовое значение');
            $table->decimal('max_value', 15, 4)->nullable()->comment('Максимальное числовое значение');
            
            $table->timestamp('last_updated')->useCurrent()->useCurrentOnUpdate()->comment('Время последнего обновления');
            $table->timestamps();
            
            // Индексы для быстрого поиска фильтров
            $table->index(['category_id', 'attribute_id'], 'idx_category_attribute');
            $table->index(['category_id', 'products_count'], 'idx_category_popular');
            $table->index(['last_updated'], 'idx_updated');
            
            // Внешние ключи
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('product_attributes')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_filters_cache');
    }
};
