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
            // Сначала удаляем уникальный индекс
            $table->dropUnique(['slug']);
            // Удаляем поле slug
            $table->dropColumn('slug');
        });
        
        Schema::table('manufacturers', function (Blueprint $table) {
            // Создаем поле заново с нужными параметрами
            $table->string('slug', 255)->unique()->nullable()->default(null)->comment('URL slug')->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('manufacturers', function (Blueprint $table) {
            // Удаляем уникальный индекс и поле
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
        
        Schema::table('manufacturers', function (Blueprint $table) {
            // Возвращаем поле к исходному состоянию (без nullable и default)
            $table->string('slug', 255)->unique()->comment('URL slug')->after('name');
        });
    }
};
