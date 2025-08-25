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
        Schema::table('forms', function (Blueprint $table) {
            // Добавляем новое JSON поле
            $table->json('data')->nullable()->after('user_id');
            
            // Удаляем старые поля
            $table->dropColumn([
                'message',
                'specification_file_original_name',
                'specification_file_s3_path',
                'requisites_file_original_name',
                'requisites_file_s3_path'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            // Восстанавливаем старые поля
            $table->text('message')->nullable();
            $table->string('specification_file_original_name')->nullable();
            $table->string('specification_file_s3_path')->nullable();
            $table->string('requisites_file_original_name')->nullable();
            $table->string('requisites_file_s3_path')->nullable();
            
            // Удаляем JSON поле
            $table->dropColumn('data');
        });
    }
};
