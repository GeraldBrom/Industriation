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
        // Удаляем category_id из products
        Schema::table('products', function (Blueprint $table) {
            // Удаляем внешний ключ и индексы
            $table->dropForeign(['category_id']);
            $table->dropIndex('idx_category_status');
            $table->dropIndex('idx_category_manufacturer_status');
            $table->dropColumn('category_id');
        });

        // Создаём pivot таблицу для связи товаров с категориями (многие-ко-многим)
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('ID товара');
            $table->unsignedBigInteger('category_id')->comment('ID категории');
            $table->unsignedBigInteger('external_category_id')->nullable()->comment('ID категории в CMS Public');
            $table->boolean('is_primary')->default(false)->comment('Является ли основной категорией товара');
            $table->integer('sort_order')->default(0)->comment('Порядок отображения');
            $table->timestamps();

            // Уникальная связь товар-категория
            $table->unique(['product_id', 'category_id'], 'unique_product_category');
            
            // Индексы для быстрого поиска
            $table->index('product_id', 'idx_product_categories_product_id');
            $table->index('category_id', 'idx_product_categories_category_id');
            $table->index('external_category_id', 'idx_product_categories_external_id');
            $table->index(['product_id', 'is_primary'], 'idx_product_primary_category');

            // Внешние ключи
            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('cascade');

            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем pivot таблицу
        Schema::dropIfExists('product_categories');

        // Восстанавливаем category_id в products
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('sku_org')->comment('Категория товара');
            
            // Восстанавливаем индексы
            $table->index(['category_id', 'status'], 'idx_category_status');
            $table->index(['category_id', 'manufacturer_id', 'status'], 'idx_category_manufacturer_status');
            
            // Восстанавливаем внешний ключ
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->onDelete('restrict');
        });
    }
};
