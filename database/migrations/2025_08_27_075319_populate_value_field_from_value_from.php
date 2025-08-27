<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Наполняем поле value данными из value_from одним SQL-запросом для максимальной производительности
        // Это безопасно, так как мы обновляем только записи где value IS NULL
        
        $affectedRows = DB::statement("
            UPDATE product_attribute_values 
            SET value = value_from, updated_at = NOW()
            WHERE value_from IS NOT NULL 
            AND value_from != '' 
            AND value IS NULL
        ");
        
        if ($affectedRows) {
            echo "Обновлено записей в product_attribute_values: " . $affectedRows . "\n";
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // В down() мы можем очистить поле value, вернув к состоянию до миграции
        DB::statement("
            UPDATE product_attribute_values 
            SET value = NULL, updated_at = NOW()
            WHERE value = value_from 
            AND value_from IS NOT NULL
        ");
    }
};
