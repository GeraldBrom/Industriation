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
        // Проверяем, существует ли колонка status (для боевого сервера)
        if (Schema::hasColumn('series', 'status')) {
            Schema::table('series', function (Blueprint $table) {
                // Временно удаляем внешний ключ и старые индексы (если есть)
                try {
                    $table->dropForeign(['manufacturer_id']);
                } catch (\Exception $e) {
                    // Внешний ключ может отсутствовать
                }
                
                try {
                    $table->dropIndex(['manufacturer_id', 'status']);
                } catch (\Exception $e) {
                    // Индекс может отсутствовать
                }
            });
            
            Schema::table('series', function (Blueprint $table) {
                // Переименовываем поле status в is_active
                $table->renameColumn('status', 'is_active');
            });
        }
        
        // Создаём новый индекс и восстанавливаем внешний ключ
        Schema::table('series', function (Blueprint $table) {
            // Проверяем, не существует ли уже индекс
            if (!$this->indexExists('series', 'series_manufacturer_id_is_active_index')) {
                $table->index(['manufacturer_id', 'is_active'], 'series_manufacturer_id_is_active_index');
            }
            
            // Восстанавливаем внешний ключ
            if (!$this->foreignKeyExists('series', 'series_manufacturer_id_foreign')) {
                $table->foreign('manufacturer_id')
                      ->references('id')
                      ->on('manufacturers')
                      ->onDelete('cascade');
            }
        });
    }
    
    private function indexExists($table, $indexName)
    {
        $indexes = \DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
        return count($indexes) > 0;
    }
    
    private function foreignKeyExists($table, $foreignKeyName)
    {
        $foreignKeys = \DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            AND CONSTRAINT_NAME = ?
        ", [$table, $foreignKeyName]);
        return count($foreignKeys) > 0;
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            // Удаляем внешний ключ и индекс
            try {
                $table->dropForeign(['manufacturer_id']);
            } catch (\Exception $e) {
                // Внешний ключ может отсутствовать
            }
            
            try {
                $table->dropIndex('series_manufacturer_id_is_active_index');
            } catch (\Exception $e) {
                // Индекс может отсутствовать
            }
        });
        
        // Если поле is_active существует, переименовываем обратно в status
        if (Schema::hasColumn('series', 'is_active')) {
            Schema::table('series', function (Blueprint $table) {
                $table->renameColumn('is_active', 'status');
            });
            
            // Восстанавливаем старые индексы и внешний ключ
            Schema::table('series', function (Blueprint $table) {
                $table->index(['manufacturer_id', 'status']);
                $table->foreign('manufacturer_id')
                      ->references('id')
                      ->on('manufacturers')
                      ->onDelete('cascade');
            });
        }
    }
};
