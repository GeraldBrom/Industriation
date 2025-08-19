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
        Schema::table('categories', function (Blueprint $table) {
            $table->json('attribute_matrix')->nullable()->comment('Матрица атрибутов категории (группы и атрибуты)');
            
            // Индекс для поиска по матрице (MySQL 8.0+)
            $table->index(['id', 'status'], 'idx_category_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_category_active');
            $table->dropColumn('attribute_matrix');
        });
    }
};
