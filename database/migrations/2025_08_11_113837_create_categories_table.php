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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('Название категории');
            $table->string('slug', 255)->unique()->comment('URL slug');
            $table->text('description')->nullable()->default(null)->comment('Описание категории');
            $table->string('main_image', 255)->nullable()->default(null)->comment('Главное изображение категории');
            $table->string('meta_title', 255)->nullable()->default(null)->comment('SEO заголовок');
            $table->text('meta_description')->nullable()->default(null)->comment('SEO описание');
            $table->text('meta_keywords')->nullable()->default(null)->comment('SEO ключевые слова');

            // Иерархия
            $table->unsignedBigInteger('parent_id')->nullable()->comment('Родительская категория');
            // $table->integer('level')->default(0)->comment('Уровень вложенности');
            // $table->string('path', 255)->default('')->comment('Путь до категории');

            // Отображение/опции
            $table->boolean('is_active')->default(true)->comment('Активность категории');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемая категория');
            // $table->boolean('show_in_menu')->default(false)->comment('Показывать в меню');
            // $table->boolean('has_filters')->default(false)->comment('Имеет фильтры');
            // $table->integer('products_count')->default(0)->comment('Количество товаров');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'is_active', 'sort_order']);
            $table->index(['is_featured', 'is_active']);

        });

        // Внешний ключ для parent_id (самоссылка)
        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('parent_id')
                  ->references('id')
                  ->on('categories')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем внешний ключ
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::dropIfExists('categories');
    }
};
