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
        // 1. Составной индекс для оптимизации JOIN между product_attribute_values и product_categories
        Schema::table('product_attribute_values', function (Blueprint $table) {
            // Этот индекс критически важен для генерации фильтров
            // Покрывает связку с product_categories через product_id и позволяет быстро фильтровать по attribute_id
            if (!Schema::hasIndex('product_attribute_values', 'idx_pav_product_attribute_covering')) {
                $table->index(
                    ['product_id', 'attribute_id', 'value_from', 'value_to', 'value'], 
                    'idx_pav_product_attribute_covering'
                );
            }
            
            // Дополнительный индекс для подсчета DISTINCT продуктов по атрибутам
            if (!Schema::hasIndex('product_attribute_values', 'idx_pav_attribute_product')) {
                $table->index(['attribute_id', 'product_id'], 'idx_pav_attribute_product');
            }
        });

        // 2. Оптимизация индексов на product_categories для быстрой фильтрации по категориям
        Schema::table('product_categories', function (Blueprint $table) {
            // Индекс для быстрого поиска продуктов в категории (оптимизирует WHERE IN условие)
            if (!Schema::hasIndex('product_categories', 'idx_pc_category_product_covering')) {
                $table->index(['category_id', 'product_id'], 'idx_pc_category_product_covering');
            }
        });

        // 3. Составной индекс на product_attributes для JOIN с groups
        Schema::table('product_attributes', function (Blueprint $table) {
            if (!Schema::hasIndex('product_attributes', 'idx_pa_id_group_covering')) {
                $table->index(['id', 'group_id', 'name', 'type', 'is_range'], 'idx_pa_id_group_covering');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            if (Schema::hasIndex('product_attribute_values', 'idx_pav_product_attribute_covering')) {
                $table->dropIndex('idx_pav_product_attribute_covering');
            }
            if (Schema::hasIndex('product_attribute_values', 'idx_pav_attribute_product')) {
                $table->dropIndex('idx_pav_attribute_product');
            }
        });

        Schema::table('product_categories', function (Blueprint $table) {
            if (Schema::hasIndex('product_categories', 'idx_pc_category_product_covering')) {
                $table->dropIndex('idx_pc_category_product_covering');
            }
        });

        Schema::table('product_attributes', function (Blueprint $table) {
            if (Schema::hasIndex('product_attributes', 'idx_pa_id_group_covering')) {
                $table->dropIndex('idx_pa_id_group_covering');
            }
        });
    }
};
