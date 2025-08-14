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
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('Название страны');
            $table->string('flag_image', 255)->nullable()->default(null)->comment('Картинка флага страны');
            // $table->string('code', 3)->unique()->comment('Код страны (ISO 3166-1 alpha-3)');
            // $table->string('code_short', 2)->unique()->nullable()->comment('Краткий код страны (ISO 3166-1 alpha-2)');
            // $table->string('currency', 3)->nullable()->comment('Валюта страны');
            // $table->boolean('is_active')->default(true)->comment('Активность страны');
            // $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
