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
        // Индексы для таблицы products
        Schema::table('products', function (Blueprint $table) {
            // Составной индекс для сортировки товаров
            $table->index(['is_active', 'sort_order', 'name'], 'idx_products_active_sort');
            // Индекс для поиска по SKU и имени
            $table->index(['sku', 'name'], 'idx_products_search');
            // Индекс для фильтрации по цене
            $table->index('price', 'idx_products_price');
            // Индекс для товаров в наличии
            $table->index(['is_active', 'quantity'], 'idx_products_stock');
        });

        // Индексы для таблицы product_categories
        Schema::table('product_categories', function (Blueprint $table) {
            // Составной индекс для связи продукт-категория (главный индекс для JOIN)
            $table->index(['category_id', 'product_id'], 'idx_product_categories_main');
            // Обратный индекс для поиска категорий товара
            $table->index(['product_id', 'category_id'], 'idx_product_categories_reverse');
            // Индекс для внешних категорий
            $table->index('external_category_id', 'idx_product_categories_external');
        });

        // Индексы для таблицы categories
        Schema::table('categories', function (Blueprint $table) {
            // Составной индекс для активных категорий с сортировкой
            $table->index(['is_active', 'sort_order', 'name'], 'idx_categories_active_sort');
            // Индекс для поиска дочерних категорий
            $table->index(['parent_id', 'is_active'], 'idx_categories_parent_active');
            // Уникальный индекс для slug (если его еще нет)
            if (!Schema::hasIndex('categories', 'categories_slug_unique')) {
                $table->unique('slug', 'idx_categories_slug_unique');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем индексы в обратном порядке
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_active_sort');
            $table->dropIndex('idx_categories_parent_active');
            if (Schema::hasIndex('categories', 'idx_categories_slug_unique')) {
                $table->dropUnique('idx_categories_slug_unique');
            }
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropIndex('idx_product_categories_main');
            $table->dropIndex('idx_product_categories_reverse');
            $table->dropIndex('idx_product_categories_external');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_sort');
            $table->dropIndex('idx_products_search');
            $table->dropIndex('idx_products_price');
            $table->dropIndex('idx_products_stock');
        });
    }
};
