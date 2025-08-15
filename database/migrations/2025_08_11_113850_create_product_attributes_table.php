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
            $table->string('name', 255)->comment('Название атрибута');

            $table->string('alias')->nullable()->default(null)->comment('Алиас атрибута');

            $table->unsignedTinyInteger('type')->nullable()->comment('Тип значения атрибута');
            $table->text('description')->nullable()->default(null)->comment('Описание');

            $table->unsignedTinyInteger('is_range')->default(0)->comment('Это от/до? 0-нет, 1-да');
            $table->unsignedInteger('metric_id')->nullable()->default(null)->comment('Метрика');

            $table->string('value_class')->nullable()->comment('Название модели справочника');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['name', 'alias']);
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
