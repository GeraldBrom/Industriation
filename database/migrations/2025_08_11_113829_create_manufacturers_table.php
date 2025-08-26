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
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('Название производителя');

            $table->text('description')->nullable()->default(null)->comment('Описание производителя');
            $table->string('image', 255)->nullable()->default(null)->comment('Логотип производителя');

            $table->boolean('status')->default(true)->comment('Активность производителя');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемый производитель');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');

            $table->unsignedBigInteger('country_id')->nullable()->default(null)->comment('Страна производителя');

            //            $table->string('slug', 255)->unique()->comment('URL slug');
            //            $table->integer('products_count')->default(0)->comment('Количество товаров');
            //            $table->string('website', 255)->nullable()->default(null)->comment('Официальный сайт');
            //            $table->string('email', 255)->nullable()->default(null)->comment('Email для связи');
            //            $table->string('phone', 50)->nullable()->default(null)->comment('Телефон');
            // Поля для интеграции
            //            $table->decimal('price_multiplier', 8, 3)->default(1.000)->comment('Множитель цены');
            //            $table->decimal('min_order_amount', 15, 2)->default(0.00)->comment('Минимальная сумма заказа');
            //            $table->integer('warranty_months')->default(0)->comment('Гарантия в месяцах');
            //            $table->json('categories')->nullable()->comment('Связанные категории');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort_order']);
            $table->index(['country_id']);
            // $table->fullText(['name', 'description']); // Отключено для совместимости с SQLite
        });

        // Внешний ключ для country_id
        Schema::table('manufacturers', function (Blueprint $table) {
            $table->foreign('country_id')
                ->references('id')
                ->on('countries')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем внешний ключ
        Schema::table('manufacturers', function (Blueprint $table) {
            $table->dropForeign(['country_id']);
        });

        Schema::dropIfExists('manufacturers');
    }
};
