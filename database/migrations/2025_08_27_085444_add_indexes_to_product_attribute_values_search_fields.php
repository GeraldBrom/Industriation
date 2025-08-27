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
        Schema::table('product_attribute_values', function (Blueprint $table) {
            // Индексы для полей поиска в фильтрах
            $table->index('value', 'idx_product_attribute_values_value');
            $table->index('value_from', 'idx_product_attribute_values_value_from');
            $table->index('value_to', 'idx_product_attribute_values_value_to');
            
            // Составные индексы для комбинированных поисков
            $table->index(['product_attribute_id', 'value_from'], 'idx_product_attribute_values_attr_value_from');
            $table->index(['product_attribute_id', 'value_to'], 'idx_product_attribute_values_attr_value_to');
            
            // Составной индекс для диапазонных запросов (BETWEEN value_from AND value_to)
            $table->index(['product_attribute_id', 'value_from', 'value_to'], 'idx_product_attribute_values_range');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            // Удаление индексов
            $table->dropIndex('idx_product_attribute_values_value');
            $table->dropIndex('idx_product_attribute_values_value_from');
            $table->dropIndex('idx_product_attribute_values_value_to');
            $table->dropIndex('idx_product_attribute_values_attr_value_from');
            $table->dropIndex('idx_product_attribute_values_attr_value_to');
            $table->dropIndex('idx_product_attribute_values_range');
        });
    }
};
