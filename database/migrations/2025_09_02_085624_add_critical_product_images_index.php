<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * КРИТИЧЕСКОЕ исправление N+1 проблемы с product_images
     * Из логов: каждый запрос сканирует 271,927 строк (Rows_examined: 271927)
     */
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            // Основной индекс для быстрого поиска изображений товара
            $table->index(['product_id', 'deleted_at'], 'idx_product_images_product_deleted');
            
            // Дополнительный индекс для сортировки
            $table->index(['product_id', 'sort_order', 'deleted_at'], 'idx_product_images_product_sort_deleted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex('idx_product_images_product_deleted');
            $table->dropIndex('idx_product_images_product_sort_deleted');
        });
    }
};
