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
        Schema::create('series', function (Blueprint $table) {
            $table->id();

            $table->string('name', 255)->comment('Название серии');
            $table->string('image', 255)->nullable()->default(null)->comment('Изображение серии');
            $table->boolean('status')->default(true)->comment('Активность серии');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');

            $table->unsignedBigInteger('manufacturer_id')->comment('Производитель серии');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['manufacturer_id', 'status']);
            $table->index(['sort_order']);
            //          $table->integer('products_count')->default(0)->comment('Количество товаров в серии');
            //          $table->string('slug', 255)->unique()->comment('URL slug');
            //          $table->text('description')->nullable()->comment('Описание серии');

        });

        // Внешний ключ для manufacturer_id
        Schema::table('series', function (Blueprint $table) {
            $table->foreign('manufacturer_id')
                ->references('id')
                ->on('manufacturers')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем внешний ключ
        Schema::table('series', function (Blueprint $table) {
            $table->dropForeign(['manufacturer_id']);
        });

        Schema::dropIfExists('series');
    }
};
