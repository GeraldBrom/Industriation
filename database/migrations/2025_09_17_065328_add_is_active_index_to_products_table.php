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
        Schema::table('products', function (Blueprint $table) {
            // Создаем индексы для быстрого поиска по активности (поле уже существует)
            $table->index(['is_active', 'status']);
            $table->index(['is_active', 'price']);
            $table->index(['is_active', 'created_at']);
        });
        
        // Обновляем is_active значениями из status для синхронизации
        DB::statement('UPDATE products SET is_active = status WHERE is_active != status');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'status']);
            $table->dropIndex(['is_active', 'price']);
            $table->dropIndex(['is_active', 'created_at']);
        });
    }
};
