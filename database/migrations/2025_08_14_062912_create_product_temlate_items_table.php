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
        Schema::create('product_temlate_items', function (Blueprint $table) {

            $table->id();

            $table->unsignedSmallInteger('order')->nullable()->comment('Позиция в шаблоне');
            $table->unsignedBigInteger('attribute_id')->index()->comment('ID атрибута');
            $table->unsignedBigInteger('attribute_group_id')->index()->nullable()->comment('ID группы атрибутов');
            $table->unsignedBigInteger('template_id')->index()->comment('ID шаблона');

            $table->timestamps();
            $table->softDeletes();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_temlate_items');
    }
};
