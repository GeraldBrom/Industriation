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
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email');
            $table->text('message')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('specification_file_original_name')->nullable();
            $table->string('specification_file_s3_path')->nullable();
            $table->string('requisites_file_original_name')->nullable();
            $table->string('requisites_file_s3_path')->nullable();
            $table->timestamps();

            // Индексы для быстрого поиска
            $table->index('phone');
            $table->index('user_id');
            $table->index('created_at');

            // Внешний ключ на пользователя
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
