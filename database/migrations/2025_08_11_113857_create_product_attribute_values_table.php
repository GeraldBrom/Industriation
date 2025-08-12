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

            $table->id();

            $table->string('value_from')->nullable()->comment('Значение');
            $table->string('value_to')->nullable()->comment('Значение');

            $table->unsignedInteger('value_from_id')->nullable()->comment('Значение из списка');
            $table->unsignedInteger('value_to_id')->nullable()->comment('Значение из справочника');

            $table->unsignedBigInteger('attribute_id')->index()->comment('Атрибут');
            $table->unsignedBigInteger('product_id')->index()->comment('id Продукта/Номенклатуры');

            $table->timestamps();
            $table->softDeletes();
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
