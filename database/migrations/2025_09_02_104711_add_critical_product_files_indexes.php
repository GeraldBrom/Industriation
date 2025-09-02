<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * КРИТИЧЕСКОЕ исправление медленных запросов к product_files
     * Из логов: запрос исследует 533,898 строк за 0.193+ секунд
     * Query: select * from `product_files` where `product_files`.`product_id` = ? AND deleted_at IS NULL
     */
    public function up(): void
    {
        Schema::table('product_files', function (Blueprint $table) {
            // Критический индекс для быстрого поиска файлов товара
            $table->index(['product_id', 'deleted_at'], 'idx_product_files_product_del_v2');
            
            // Исправляем тип product_id для совместимости с products.id
            $table->unsignedBigInteger('product_id')->change();
        });
        
        // Добавляем внешний ключ отдельно после изменения типа
        Schema::table('product_files', function (Blueprint $table) {
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_files', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropIndex('idx_product_files_product_del_v2');
        });
    }
};
