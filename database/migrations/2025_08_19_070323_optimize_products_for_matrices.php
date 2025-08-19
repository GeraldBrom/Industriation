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
        // Добавляем category_id в products
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->after('sku_org')->comment('Категория товара');
            
            // Оптимизированные индексы для матричной системы
            $table->index(['category_id', 'status'], 'idx_category_status');
            $table->index(['category_id', 'manufacturer_id', 'status'], 'idx_category_manufacturer_status');
            
            // Внешний ключ
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropIndex('idx_category_status');
            $table->dropIndex('idx_category_manufacturer_status');
            $table->dropColumn('category_id');
        });
    }
};
