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
            $table->text('description')->nullable()->comment('Описание категории');
            $table->string('image', 255)->nullable()->comment('Изображение категории');
            $table->string('meta_title', 255)->nullable()->comment('SEO заголовок');
            $table->text('meta_description')->nullable()->comment('SEO описание');
            $table->json('meta_keywords')->nullable()->comment('SEO ключевые слова');
            
            $table->unsignedBigInteger('parent_id')->nullable()->comment('Родительская категория');
            
            $table->boolean('is_active')->default(true)->comment('Активность категории');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемая категория');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->integer('level')->default(0)->comment('Уровень вложенности');
            $table->string('path', 500)->nullable()->comment('Путь до категории');
            
            $table->integer('products_count')->default(0)->comment('Количество товаров');
            $table->boolean('show_in_menu')->default(true)->comment('Показывать в меню');
            $table->boolean('has_filters')->default(false)->comment('Есть фильтры');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['parent_id', 'is_active', 'sort_order']);
            $table->index(['level', 'is_active']);
            $table->index(['is_featured', 'is_active']);
            
            // Fulltext индекс создается только в продакшене через отдельную миграцию
            // $table->fullText(['name', 'description']); // Отключено для совместимости с SQLite
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
