<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Проверяем тип базы данных
        $driver = DB::connection()->getDriverName();
        
        if ($driver === 'mysql') {
            // Для MySQL изменяем enum тип с помощью ALTER TABLE
            DB::statement("ALTER TABLE product_attribute_filters MODIFY COLUMN type ENUM('select', 'range', 'color', 'group') NOT NULL DEFAULT 'select'");
        } elseif ($driver === 'sqlite') {
            // Для SQLite не делаем ничего, поскольку SQLite не поддерживает ENUM типы
            // и тип type уже представлен как строка, которая может содержать любые значения
            // включая 'group'
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Проверяем тип базы данных
        $driver = DB::connection()->getDriverName();
        
        if ($driver === 'mysql') {
            // Для MySQL возвращаем enum тип к предыдущему состоянию
            DB::statement("ALTER TABLE product_attribute_filters MODIFY COLUMN type ENUM('select', 'range', 'color') NOT NULL DEFAULT 'select'");
        } elseif ($driver === 'sqlite') {
            // Для SQLite не делаем ничего, поскольку SQLite не поддерживает ENUM типы
        }
    }
};
