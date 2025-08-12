<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_descriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->onDelete('set null');

            $table->string('full_name', 255)->comment('Название товара');
            $table->string('slug', 255)->unique()->comment('URL slug');
            $table->text('description')->nullable()->default(null)->comment('Описание товара');
            $table->text('meta_description')->nullable()->default(null)->comment('SEO описание');
//            $table->text('short_description')->nullable()->comment('Краткое описание');
//            $table->text('full_description')->nullable()->comment('Полное описание');

            $table->string('meta_title', 255)->nullable()->default(null)->comment('SEO заголовок');
            $table->json('meta_keyword')->nullable()->default(null)->comment('SEO ключевые слова');


            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_descriptions');
    }
};
