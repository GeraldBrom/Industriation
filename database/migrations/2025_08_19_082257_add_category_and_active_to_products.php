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
        Schema::table('products', function (Blueprint $table) {
            // Добавляем is_active как алиас для status для совместимости с фабрикой
            $table->boolean('is_active')->after('status')->default(true)->comment('Активность товара (алиас для status)');
            
            // Добавляем индекс для is_active
            $table->index('is_active', 'products_is_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_is_active_index');
            $table->dropColumn('is_active');
        });
    }
};
