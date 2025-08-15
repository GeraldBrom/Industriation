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
        Schema::create('product_attribute_groups', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name', 255)->comment('Наименование группы атрибутов');
            $table->text('description')->nullable()->comment('Описание группы');
            $table->unsignedSmallInteger('order_index')->nullable()->comment('Позиция');
            $table->boolean('is_active')->default(true)->comment('Активна ли группа');
            $table->timestamps();
            $table->softDeletes();

            // Уникальные и обычные индексы
            $table->unique(['category_id', 'name'], 'unique_group_category');
            $table->index('category_id', 'product_attribute_groups_category_id_index');
            $table->index('is_active', 'product_attribute_groups_is_active_index');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_groups');
    }
};
