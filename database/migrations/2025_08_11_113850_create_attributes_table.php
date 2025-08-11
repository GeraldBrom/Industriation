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
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('Название атрибута');
            $table->string('slug', 255)->comment('URL slug');
            $table->text('description')->nullable()->comment('Описание атрибута');
            
            $table->unsignedBigInteger('attribute_group_id')->comment('Группа атрибутов');
            
            $table->enum('type', ['text', 'number', 'decimal', 'boolean', 'select', 'multiselect', 'date', 'textarea', 'file'])
                  ->default('text')->comment('Тип атрибута');
            $table->enum('input_type', ['text', 'number', 'select', 'checkbox', 'radio', 'textarea', 'file', 'date', 'range'])
                  ->default('text')->comment('Тип поля ввода');
            
            $table->boolean('is_required')->default(false)->comment('Обязательный атрибут');
            $table->boolean('is_filterable')->default(true)->comment('Используется для фильтрации');
            $table->boolean('is_searchable')->default(false)->comment('Участвует в поиске');
            $table->boolean('is_comparable')->default(false)->comment('Можно сравнивать');
            $table->boolean('is_range')->default(false)->comment('Диапазон значений (от-до)');
            $table->boolean('is_active')->default(true)->comment('Активность атрибута');
            
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->integer('values_count')->default(0)->comment('Количество значений');
            
            $table->json('validation_rules')->nullable()->comment('Правила валидации');
            $table->json('options')->nullable()->comment('Возможные значения для select');
            $table->string('unit', 50)->nullable()->comment('Единица измерения');
            $table->string('default_value', 255)->nullable()->comment('Значение по умолчанию');
            
            $table->decimal('ai_score', 3, 2)->default(0.00)->comment('Оценка AI алгоритма');
            $table->boolean('is_custom')->default(false)->comment('Создан вручную');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['attribute_group_id', 'is_active', 'sort_order']);
            $table->index(['type', 'is_filterable']);
            $table->index(['is_searchable', 'is_active']);
            $table->unique(['slug', 'attribute_group_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attributes');
    }
};
