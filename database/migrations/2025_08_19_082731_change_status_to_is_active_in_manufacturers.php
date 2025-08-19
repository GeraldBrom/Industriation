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
        Schema::table('manufacturers', function (Blueprint $table) {
            // Сначала удаляем старый индекс
            $table->dropIndex(['status', 'sort_order']);
            
            // Переименовываем поле status в is_active для унификации с другими моделями
            $table->renameColumn('status', 'is_active');
            
            // Создаём новый индекс с переименованным полем
            $table->index(['is_active', 'sort_order'], 'manufacturers_is_active_sort_order_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manufacturers', function (Blueprint $table) {
            // Удаляем новый индекс
            $table->dropIndex('manufacturers_is_active_sort_order_index');
            
            // Возвращаем обратно переименование
            $table->renameColumn('is_active', 'status');
            
            // Восстанавливаем старый индекс
            $table->index(['status', 'sort_order']);
        });
    }
};
