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
        // Проверяем и создаем специализированный индекс для оптимизации запросов с множественными категориями
        try {
            DB::statement('CREATE INDEX idx_pc_multi_category_optimized
                          ON product_categories (category_id, product_id)');
        } catch (\Exception $e) {
            // Индекс уже существует, игнорируем ошибку
        }

        // Проверяем и создаем дополнительный индекс для быстрого COUNT с JOIN
        try {
            DB::statement('CREATE INDEX idx_pc_join_optimized
                          ON product_categories (product_id, category_id)');
        } catch (\Exception $e) {
            // Индекс уже существует, игнорируем ошибку
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем созданные индексы
        try {
            DB::statement('DROP INDEX idx_pc_multi_category_optimized ON product_categories');
        } catch (\Exception $e) {
            // Индекс не существует, игнорируем ошибку
        }

        try {
            DB::statement('DROP INDEX idx_pc_join_optimized ON product_categories');
        } catch (\Exception $e) {
            // Индекс не существует, игнорируем ошибку
        }
    }
};
