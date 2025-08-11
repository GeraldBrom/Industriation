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
        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('product_id')->comment('Товар');
            $table->unsignedBigInteger('attribute_id')->comment('Атрибут');
            
            // Значения для разных типов атрибутов
            $table->string('value_text', 500)->nullable()->comment('Текстовое значение');
            $table->decimal('value_number', 15, 4)->nullable()->comment('Числовое значение');
            $table->boolean('value_boolean')->nullable()->comment('Логическое значение');
            $table->date('value_date')->nullable()->comment('Значение даты');
            $table->json('value_json')->nullable()->comment('JSON значение для сложных данных');
            
            // Для диапазонов (от-до)
            $table->string('value_from', 255)->nullable()->comment('Значение от');
            $table->string('value_to', 255)->nullable()->comment('Значение до');
            $table->decimal('number_from', 15, 4)->nullable()->comment('Числовое значение от');
            $table->decimal('number_to', 15, 4)->nullable()->comment('Числовое значение до');
            
            // Для связи со справочниками
            $table->unsignedBigInteger('reference_id')->nullable()->comment('Ссылка на значение из справочника');
            $table->string('reference_type', 100)->nullable()->comment('Тип справочника');
            
            // Метаданные
            $table->string('unit', 50)->nullable()->comment('Единица измерения');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->boolean('is_verified')->default(false)->comment('Проверено модератором');
            $table->boolean('is_visible')->default(true)->comment('Отображать на сайте');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Индексы для производительности
            $table->index(['product_id', 'attribute_id'], 'pav_product_attribute_idx');
            $table->index(['attribute_id', 'value_text'], 'pav_attr_text_idx');
            $table->index(['attribute_id', 'value_number'], 'pav_attr_number_idx');
            $table->index(['attribute_id', 'number_from', 'number_to'], 'pav_attr_range_idx');
            $table->index(['reference_type', 'reference_id'], 'pav_reference_idx');
            $table->index(['is_visible', 'is_verified'], 'pav_visibility_idx');
            
            // Уникальность на уровне продукт-атрибут (один атрибут - одно значение на продукт)
            $table->unique(['product_id', 'attribute_id'], 'pav_product_attr_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
    }
};
