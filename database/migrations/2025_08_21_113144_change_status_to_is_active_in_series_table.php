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
        Schema::table('series', function (Blueprint $table) {
            // Поле is_active уже существует, просто создаём новый индекс и внешний ключ
            $table->index(['manufacturer_id', 'is_active'], 'series_manufacturer_id_is_active_index');
            
            // Восстанавливаем внешний ключ
            $table->foreign('manufacturer_id')
                  ->references('id')
                  ->on('manufacturers')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            // Удаляем внешний ключ и индекс
            $table->dropForeign(['manufacturer_id']);
            $table->dropIndex('series_manufacturer_id_is_active_index');
        });
    }
};
