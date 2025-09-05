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
        Schema::table('product_attribute_filters', function (Blueprint $table) {
            $table->unsignedBigInteger('attribute_group_id')->nullable()->after('attribute_id')->comment('ID группы атрибутов');
            
            // Добавляем индекс
            $table->index('attribute_group_id');
            
            // Добавляем внешний ключ
            $table->foreign('attribute_group_id')
                ->references('id')
                ->on('product_attribute_groups')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_filters', function (Blueprint $table) {
            // Удаляем внешний ключ и индекс перед удалением колонки
            $table->dropForeign(['attribute_group_id']);
            $table->dropIndex(['attribute_group_id']);
            $table->dropColumn('attribute_group_id');
        });
    }
};
