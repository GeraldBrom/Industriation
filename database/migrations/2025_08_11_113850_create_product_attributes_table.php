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
        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('group_id')->nullable()->comment('ID группы атрибутов');
            $table->string('name', 255)->comment('Наименование атрибута');
            $table->string('display_name', 255)->nullable()->comment('Отображаемое название');
            $table->string('alias', 255)->nullable()->comment('Алиас атрибута');
            $table->enum('type', ['number', 'string', 'select', 'multiselect', 'boolean']);
            $table->string('unit', 50)->nullable()->comment('Единица измерения');
            $table->json('options')->nullable()->comment('Варианты для select/multiselect');
            $table->boolean('is_required')->default(false)->comment('Обязательное поле');
            $table->boolean('is_filterable')->default(false)->comment('Может использоваться для фильтрации');
            $table->integer('order_index')->default(0)->comment('Порядок в группе');
            $table->integer('priority')->default(1)->comment('Приоритет атрибута');
            $table->json('annotations')->nullable()->comment('Дополнительные данные и правила валидации');
            $table->boolean('is_active')->default(true)->comment('Активен ли атрибут');
            $table->text('description')->nullable()->comment('Описание');
            $table->unsignedTinyInteger('is_range')->default(0)->comment('Это от/до? 0-нет, 1-да');
            $table->unsignedInteger('metric_id')->nullable()->comment('Метрика');
            $table->string('value_class', 255)->nullable()->comment('Название модели справочника');
            $table->timestamps();
            $table->softDeletes();

            // Индексы
            $table->unique(['name', 'alias'], 'product_attributes_name_alias_unique');
            $table->unique(['group_id', 'name'], 'unique_attribute_group');
            $table->index('group_id', 'product_attributes_group_id_index');
            $table->index('is_active', 'product_attributes_is_active_index');
            $table->index('name', 'product_attributes_name_index');
            $table->index('is_filterable', 'product_attributes_is_filterable_index');
            $table->index('priority', 'product_attributes_priority_index');

            // Внешний ключ
            $table->foreign('group_id')
                ->references('id')
                ->on('product_attribute_groups')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем внешний ключ
        Schema::table('product_attributes', function (Blueprint $table) {
            $table->dropForeign(['attribute_group_id']);
        });

        Schema::dropIfExists('product_attributes');
    }
};
