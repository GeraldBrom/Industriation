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
            $table->string('image', 255)->nullable()->default(null)->comment('Изображение категории');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('Родительская категория');

            $table->text('description')->nullable()->default(null)->comment('Описание категории');
            $table->text('mini_description')->nullable()->default(null)->comment('Описание категории');
            $table->string('meta_title', 255)->nullable()->default(null)->comment('SEO заголовок');
            $table->text('meta_description')->nullable()->default(null)->comment('SEO описание');
            $table->json('meta_keywords')->nullable()->default(null)->comment('SEO ключевые слова');

            $table->boolean('is_active')->default(true)->comment('Активность категории');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемая категория');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'is_active', 'sort_order']);
            $table->index(['level', 'is_active']);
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
