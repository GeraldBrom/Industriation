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
        Schema::create('product_temlates', function (Blueprint $table) {

            $table->id();
            $table->string('name')->comment('Название шаблона');
            $table->integer('user_id')->index()->comment('ID пользователя');

            $table->boolean('import_status')->nullable()->default(null)->comment('Стутус при импорте 0-ошибка 1-завершено');
            $table->string('import_error', 333)->nullable()->default(null)->comment('выывод ошибки при импорте');
            $table->unsignedInteger('import_rows')->nullable()->default(null)->comment('кол-во строк при импорте');

            $table->boolean('transfer_status')->nullable()->default(null)->comment('Стутус при трансфере 0-ошибка 1-завершено');
            $table->string('transfer_error', 333)->nullable()->default(null)->comment('вывод ошибки при трансфере');
            $table->unsignedInteger('transfer_rows')->nullable()->default(null)->comment('кол-во строк при трансфере');

            $table->timestamps();
            $table->softDeletes();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_temlates');
    }
};
