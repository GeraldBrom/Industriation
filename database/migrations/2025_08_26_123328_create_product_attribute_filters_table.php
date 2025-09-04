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
        Schema::create('product_attribute_filters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attribute_id')->comment('ID атрибута');
            $table->unsignedBigInteger('category_id')->comment('ID категории');
            $table->string('name')->comment('Название фильтра');
            $table->string('slug')->comment('Slug фильтра');
            $table->enum('type', ['select', 'range', 'color', 'group'])->default('select')->comment('Тип фильтра');
            $table->json('options')->nullable()->comment('Опции фильтра');
            $table->boolean('is_active')->default(true)->comment('Активен ли фильтр');
            $table->integer('priority')->default(0)->comment('Приоритет отображения');
            $table->string('unit', 50)->nullable()->comment('Единица измерения');
            $table->timestamps();
            $table->softDeletes();

            // Индексы
            $table->index('attribute_id');
            $table->index('category_id');
            $table->index(['category_id', 'is_active']);
            $table->unique(['category_id', 'slug']);

            // Внешние ключи
            $table->foreign('attribute_id')
                ->references('id')
                ->on('product_attributes')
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
        Schema::dropIfExists('product_attribute_filters');
    }
};