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
        // Внешние ключи для таблицы manufacturers
        Schema::table('manufacturers', function (Blueprint $table) {
            $table->foreign('country_id')
                  ->references('id')
                  ->on('countries')
                  ->onDelete('set null');
        });

        // Внешние ключи для таблицы series
        Schema::table('series', function (Blueprint $table) {
            $table->foreign('manufacturer_id')
                  ->references('id')
                  ->on('manufacturers')
                  ->onDelete('cascade');
        });

        // Внешние ключи для таблицы categories (самоссылка)
        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('parent_id')
                  ->references('id')
                  ->on('categories')
                  ->onDelete('cascade');
        });

        // Внешние ключи для таблицы attribute_groups
        Schema::table('attribute_groups', function (Blueprint $table) {
            $table->foreign('category_id')
                  ->references('id')
                  ->on('categories')
                  ->onDelete('cascade');
        });

        // Внешние ключи для таблицы attributes
        Schema::table('attributes', function (Blueprint $table) {
            $table->foreign('attribute_group_id')
                  ->references('id')
                  ->on('attribute_groups')
                  ->onDelete('cascade');
        });

        // Внешние ключи для таблицы products
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('category_id')
                  ->references('id')
                  ->on('categories')
                  ->onDelete('restrict');
                  
            $table->foreign('manufacturer_id')
                  ->references('id')
                  ->on('manufacturers')
                  ->onDelete('set null');
                  
            $table->foreign('series_id')
                  ->references('id')
                  ->on('series')
                  ->onDelete('set null');
        });

        // Внешние ключи для таблицы product_attribute_values
        Schema::table('product_attribute_values', function (Blueprint $table) {
            $table->foreign('product_id')
                  ->references('id')
                  ->on('products')
                  ->onDelete('cascade');
                  
            $table->foreign('attribute_id')
                  ->references('id')
                  ->on('attributes')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['attribute_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['manufacturer_id']);
            $table->dropForeign(['series_id']);
        });

        Schema::table('attributes', function (Blueprint $table) {
            $table->dropForeign(['attribute_group_id']);
        });

        Schema::table('attribute_groups', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::table('series', function (Blueprint $table) {
            $table->dropForeign(['manufacturer_id']);
        });

        Schema::table('manufacturers', function (Blueprint $table) {
            $table->dropForeign(['country_id']);
        });
    }
};
