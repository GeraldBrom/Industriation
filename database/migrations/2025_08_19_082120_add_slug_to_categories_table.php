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
            $table->string('slug', 255)->after('name')->unique()->comment('URL-слаг категории');
            
            // Добавляем недостающие поля для совместимости с фабрикой
            $table->string('main_image', 255)->nullable()->after('image')->comment('Главное изображение категории');
            $table->string('meta_keywords', 500)->nullable()->after('meta_description')->comment('Ключевые слова для SEO');
            $table->boolean('is_active')->default(true)->after('status')->comment('Активна ли категория');
            $table->boolean('is_featured')->default(false)->after('is_active')->comment('Рекомендуемая категория');
            
            // Добавляем индексы
            $table->index('slug', 'categories_slug_index');
            $table->index('is_active', 'categories_is_active_index');
            $table->index('is_featured', 'categories_is_featured_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_slug_index');
            $table->dropIndex('categories_is_active_index');
            $table->dropIndex('categories_is_featured_index');
            
            $table->dropColumn(['slug', 'main_image', 'meta_keywords', 'is_active', 'is_featured']);
        });
    }
};
