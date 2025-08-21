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
            // Добавляем поле для связи с внешней системой (CMS Public)
            $table->unsignedBigInteger('external_category_id')->nullable()->after('id')->comment('ID категории в CMS Public');
            
            // Индекс для быстрого поиска по external_category_id
            $table->index('external_category_id', 'idx_categories_external_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_external_id');
            $table->dropColumn('external_category_id');
        });
    }
};
