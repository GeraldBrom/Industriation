<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * КРИТИЧЕСКОЕ исправление медленных запросов к product_files
     * Из логов: запрос исследует 533,898 строк за 0.193+ секунд
     * Query: select * from `product_files` where `product_files`.`product_id` = ? AND deleted_at IS NULL
     * 
     * ВАЖНО: Найдено 115,411 orphaned записей. ТОЛЬКО ИНДЕКС - без внешнего ключа для безопасности
     */
    public function up(): void
    {
        Schema::table('product_files', function (Blueprint $table) {
            // Критический индекс для быстрого поиска файлов товара
            $table->index(['product_id', 'deleted_at'], 'idx_product_files_product_del_v3');
            
            // Исправляем тип product_id для совместимости с products.id
            $table->unsignedBigInteger('product_id')->change();
        });
        
        // ВНЕШНИЙ КЛЮЧ НЕ СОЗДАЕМ - есть orphaned записи!
        // Для создания FK нужно сначала очистить данные вручную:
        // DELETE pf FROM product_files pf LEFT JOIN products p ON pf.product_id = p.id WHERE p.id IS NULL
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_files', function (Blueprint $table) {
            // Внешний ключ не создавался, поэтому только индекс удаляем
            $table->dropIndex('idx_product_files_product_del_v3');
        });
    }
};
