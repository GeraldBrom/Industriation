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
        Schema::create('product_template_items', function (Blueprint $table) {

            $table->id();

            $table->unsignedSmallInteger('order')->nullable()->comment('Позиция в шаблоне');
            $table->unsignedBigInteger('attribute_id')->comment('ID атрибута');
            $table->unsignedBigInteger('attribute_group_id')->nullable()->comment('ID группы атрибутов');
            $table->unsignedBigInteger('template_id')->comment('ID шаблона');
            $table->boolean('is_required')->default(false)->comment('Обязательное поле');
            $table->text('default_value')->nullable()->comment('Значение по умолчанию');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['template_id', 'attribute_id'], 'unique_template_attribute');
            $table->index('attribute_id', 'product_template_items_attribute_id_index');
            $table->index('attribute_group_id', 'product_template_items_attribute_group_id_index');
            $table->index('template_id', 'product_template_items_template_id_index');

            $table->foreign('attribute_id', 'product_template_items_attribute_id_foreign')
                ->references('id')
                ->on('product_attributes')
                ->onDelete('cascade');

            $table->foreign('template_id', 'product_template_items_template_id_foreign')
                ->references('id')
                ->on('product_templates')
                ->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_template_items');
    }
};
