<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_attribute_values_optimized', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('ID товара');
            $table->unsignedBigInteger('attribute_id')->comment('ID атрибута');
            $table->unsignedBigInteger('category_id')->comment('ID категории для партицирования');
            
            // Универсальные поля для значений (аналог wp_postmeta)
            $table->text('meta_value')->nullable()->comment('Основное значение атрибута');
            $table->decimal('meta_value_num', 15, 4)->nullable()->comment('Числовое значение для сортировки/фильтрации');
            $table->date('meta_value_date')->nullable()->comment('Значение-дата');
            
            // Поля для диапазонов
            $table->decimal('range_from', 15, 4)->nullable()->comment('Начало диапазона');
            $table->decimal('range_to', 15, 4)->nullable()->comment('Конец диапазона');
            $table->string('unit', 50)->nullable()->comment('Единица измерения');
            
            // Метаданные
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            
            $table->timestamps();
            
            // Составные индексы для быстрой фильтрации
            $table->unique(['product_id', 'attribute_id'], 'unique_product_attr');
            
            // Индекс для meta_value - используем разные подходы для MySQL и SQLite
            if (DB::getDriverName() === 'mysql') {
                // В MySQL можем использовать ограничение длины для текстовых полей
                $table->index(['category_id', 'attribute_id', DB::raw('meta_value(191)')], 'idx_category_attr_value');
            } else {
                // В SQLite просто индексируем полное поле
                $table->index(['category_id', 'attribute_id', 'meta_value'], 'idx_category_attr_value');
            }
            
            $table->index(['category_id', 'attribute_id', 'meta_value_num'], 'idx_category_attr_num');
            $table->index(['category_id', 'attribute_id', 'range_from', 'range_to'], 'idx_category_attr_range');
            
            // Внешние ключи для обеспечения целостности данных
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('attribute_id')->references('id')->on('product_attributes')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values_optimized');
    }
};
