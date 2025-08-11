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
        Schema::create('attribute_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('Название группы атрибутов');
            $table->string('slug', 255)->comment('URL slug');
            $table->text('description')->nullable()->comment('Описание группы');
            
            $table->unsignedBigInteger('category_id')->nullable()->comment('Категория для группы атрибутов');
            
            $table->boolean('is_active')->default(true)->comment('Активность группы');
            $table->boolean('is_required')->default(false)->comment('Обязательная группа');
            $table->boolean('is_filterable')->default(true)->comment('Используется для фильтрации');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->integer('attributes_count')->default(0)->comment('Количество атрибутов в группе');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['category_id', 'is_active', 'sort_order']);
            $table->index(['is_filterable', 'is_active']);
            $table->index(['slug', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attribute_groups');
    }
};
