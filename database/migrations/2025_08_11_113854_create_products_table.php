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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            //            $table->string('name', 255)->comment('Название товара');
            //            $table->string('slug', 255)->unique()->comment('URL slug');
            //            $table->text('description')->nullable()->comment('Описание товара');
            //            $table->text('short_description')->nullable()->comment('Краткое описание');
            //            $table->text('full_description')->nullable()->comment('Полное описание');
            $table->string('name', 255)->nullable()->default(null)->comment('Наименование товара');
            $table->string('sku', 255)->comment('Артикул товара');
            $table->string('sku_org', 255)->comment('Артикул поставщика');
            $table->string('upc', 100)->nullable()->default(null)->comment('Артикул поставщика');
            //            $table->string('barcode', 100)->nullable()->comment('Штрих-код');
            //            $table->string('model', 100)->nullable()->comment('Модель');

            // Цены
            $table->decimal('vat_rate', 5, 4)->default(0.20)->comment('Ставка налога в долях, например 0.2 = 20%');
            $table->decimal('price', 15, 4)->comment('Цена товара');
            //            $table->decimal('sale_price', 15, 2)->nullable()->comment('Цена со скидкой');
            //            $table->decimal('cost_price', 15, 2)->nullable()->comment('Закупочная цена');
            //            $table->decimal('compare_price', 15, 2)->nullable()->comment('Цена для сравнения');

            // Изображения и медиа
            $table->string('main_image', 255)->nullable()->default(null)->comment('Главная картинка товара (ссылка)');
            //            $table->json('videos')->nullable()->comment('Массив видео товара');
            //            $table->json('documents')->nullable()->comment('Документы и инструкции');

            // Количество и склад
            $table->integer('quantity')->default(0)->comment('Количество на складе');
            $table->integer('quantity_remote')->default(1)->comment('Кол-во на удаленном складе');
            $table->integer('quantity_days')->nullable()->comment('Дней до поставки');
            //            $table->boolean('track_inventory')->default(true)->comment('Отслеживать остатки');
            //            $table->boolean('allow_backorder')->default(false)->comment('Разрешить предзаказ');

            // Физические характеристики
            //            $table->decimal('weight', 8, 3)->nullable()->comment('Вес в кг');
            //            $table->decimal('length', 8, 2)->nullable()->comment('Длина в см');
            //            $table->decimal('width', 8, 2)->nullable()->comment('Ширина в см');
            //            $table->decimal('height', 8, 2)->nullable()->comment('Высота в см');
            //            $table->decimal('volume', 8, 3)->nullable()->comment('Объем в м3');

            // SEO
            //            $table->string('meta_title', 255)->nullable()->comment('SEO заголовок');
            //            $table->text('meta_description')->nullable()->comment('SEO описание');
            //            $table->json('meta_keywords')->nullable()->comment('SEO ключевые слова');

            // Статусы и флаги
            $table->boolean('status')->default(true)->comment('Активность товара');
            $table->boolean('is_featured')->default(false)->comment('Рекомендуемый товар');
            //            $table->boolean('is_digital')->default(false)->comment('Цифровой товар');
            //            $table->boolean('requires_shipping')->default(true)->comment('Требует доставки');
            //            $table->boolean('is_taxable')->default(true)->comment('Облагается налогом');

            // Рейтинг и отзывы
            //            $table->decimal('rating', 3, 2)->default(0.00)->comment('Средний рейтинг');
            //            $table->integer('reviews_count')->default(0)->comment('Количество отзывов');
            $table->integer('views_count')->default(0)->comment('Количество просмотров');
            $table->integer('sales_count')->default(0)->comment('Количество продаж');

            // Даты
            //            $table->datetime('available_from')->nullable()->comment('Доступен с');
            //            $table->datetime('available_until')->nullable()->comment('Доступен до');

            // Дополнительные поля
            //            $table->json('specifications')->nullable()->comment('Технические характеристики');
            //            $table->json('features')->nullable()->comment('Особенности товара');
            //            $table->json('related_products')->nullable()->comment('Связанные товары'); // в другой таблице
            //            $table->json('accessories')->nullable()->comment('Аксессуары');

            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            //            $table->text('admin_notes')->nullable()->comment('Заметки администратора');

            // Связи
            //            $table->unsignedBigInteger('category_id')->comment('Категория товара');
            $table->unsignedBigInteger('manufacturer_id')->nullable()->comment('Производитель');
            $table->unsignedBigInteger('series_id')->nullable()->comment('Серия');

            $table->timestamps();
            $table->softDeletes();

            // Индексы для производительности
            $table->index(['manufacturer_id', 'status']);
            $table->index(['series_id', 'status']);
            $table->index(['is_featured', 'status']);
            $table->index(['price', 'status']);
            $table->index(['created_at', 'status']);

        });

        // Внешние ключи для связей
        Schema::table('products', function (Blueprint $table) {

            $table->foreign('manufacturer_id')
                ->references('id')
                ->on('manufacturers')
                ->onDelete('set null');

            $table->foreign('series_id')
                ->references('id')
                ->on('series')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Удаляем внешние ключи
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['manufacturer_id']);
            $table->dropForeign(['series_id']);
        });

        Schema::dropIfExists('products');
    }
};
