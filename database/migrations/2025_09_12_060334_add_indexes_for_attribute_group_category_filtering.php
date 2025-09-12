<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Добавляет индексы для оптимизации исправленной логики фильтрации по категориям групп атрибутов.
     * Эти индексы поддерживают новые JOIN и WHERE условия после исправления проблемы с атрибутами из чужих групп.
     */
    public function up(): void
    {
        Schema::table('product_attribute_groups', function (Blueprint $table) {
            // Составной индекс для оптимизации JOIN с product_attributes и фильтрации по category_id
            if (!Schema::hasIndex('product_attribute_groups', 'idx_pag_id_category_covering')) {
                $table->index(['id', 'category_id', 'is_active'], 'idx_pag_id_category_covering');
            }
            
            // Обратный индекс для оптимизации WHERE IN (category_id) запросов
            if (!Schema::hasIndex('product_attribute_groups', 'idx_pag_category_id_active')) {
                $table->index(['category_id', 'id', 'is_active'], 'idx_pag_category_id_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_groups', function (Blueprint $table) {
            if (Schema::hasIndex('product_attribute_groups', 'idx_pag_id_category_covering')) {
                $table->dropIndex('idx_pag_id_category_covering');
            }
            if (Schema::hasIndex('product_attribute_groups', 'idx_pag_category_id_active')) {
                $table->dropIndex('idx_pag_category_id_active');
            }
        });
    }
};
