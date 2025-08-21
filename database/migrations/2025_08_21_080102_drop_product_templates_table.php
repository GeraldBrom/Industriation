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
        Schema::dropIfExists('product_templates');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Восстановление таблицы из оригинальной миграции
        Schema::create('product_templates', function (Blueprint $table) {
            $table->id();
            $table->integer('template_id')->nullable()->comment('ID шаблона из AI Matrices');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('type', 100)->nullable()->comment('Тип шаблона');
            $table->string('type_value', 255)->nullable()->comment('Значение типа');
            $table->json('values')->nullable()->comment('Дополнительные данные шаблона');
            $table->boolean('is_active')->default(true)->comment('Активен ли шаблон');
            $table->timestamp('last_sync_at')->nullable()->comment('Последняя синхронизация');
            $table->string('name', 255)->comment('Название шаблона');
            $table->integer('user_id')->comment('ID пользователя');
            $table->boolean('import_status')->nullable()->comment('Статус при импорте 0-ошибка 1-завершено');
            $table->string('import_error', 333)->nullable()->comment('Вывод ошибки при импорте');
            $table->unsignedInteger('import_rows')->nullable()->comment('Кол-во строк при импорте');
            $table->boolean('transfer_status')->nullable()->comment('Статус при трансфере 0-ошибка 1-завершено');
            $table->string('transfer_error', 333)->nullable()->comment('Вывод ошибки при трансфере');
            $table->unsignedInteger('transfer_rows')->nullable()->comment('Кол-во строк при трансфере');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('template_id', 'unique_template_id');
            $table->index('user_id', 'product_templates_user_id_index');
            $table->index('template_id', 'product_templates_template_id_index');
            $table->index('category_id', 'product_templates_category_id_index');
            $table->index('is_active', 'product_templates_is_active_index');
        });
    }
};
