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
            $table->string('slug', 255)->unique()->comment('URL slug');
            $table->text('description')->nullable()->comment('Описание серии');
            $table->string('image', 255)->nullable()->comment('Изображение серии');
            
            $table->unsignedBigInteger('manufacturer_id')->comment('Производитель серии');
            
            $table->boolean('is_active')->default(true)->comment('Активность серии');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->integer('products_count')->default(0)->comment('Количество товаров в серии');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['manufacturer_id', 'is_active']);
            $table->index(['sort_order']);
            // $table->fullText(['name', 'description']); // Отключено для совместимости с SQLite
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
