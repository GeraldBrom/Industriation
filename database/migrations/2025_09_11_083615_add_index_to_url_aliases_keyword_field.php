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
        Schema::table('url_aliases', function (Blueprint $table) {
            // Добавляем индекс на поле keyword для быстрого поиска
            $table->index('keyword', 'idx_url_aliases_keyword');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('url_aliases', function (Blueprint $table) {
            // Удаляем индекс при откате миграции
            $table->dropIndex('idx_url_aliases_keyword');
        });
    }
};
