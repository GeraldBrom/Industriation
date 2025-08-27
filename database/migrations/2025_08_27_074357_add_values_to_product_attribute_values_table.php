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
        try {
            Schema::table('product_attribute_values', function (Blueprint $table) {
                $table->string('value')->nullable()->after('value_to')->comment('Исходное значение атрибута');
            });
        } catch (\Exception $e) {
            // Колонка уже существует - игнорируем ошибку
            if (strpos($e->getMessage(), 'duplicate column') === false) {
                throw $e;
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            if (Schema::hasColumn('product_attribute_values', 'value')) {
                $table->dropColumn('value');
            }
        });
    }
};
