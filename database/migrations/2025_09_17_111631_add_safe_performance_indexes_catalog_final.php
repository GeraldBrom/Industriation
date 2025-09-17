<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Безопасное добавление индексов с обработкой исключений
        
        // 1. Индекс для manufacturer_id в products (если его нет)
        $this->safeAddIndex('products', 'manufacturer_id', 'idx_products_manuf_new');
        
        // 2. Составной индекс для оптимизации EXISTS запросов
        $this->safeAddIndex('products', ['is_active', 'deleted_at', 'id'], 'idx_products_exists_opt');
        
        // 3. Индексы для manufacturers
        $this->safeAddIndex('manufacturers', ['is_active', 'deleted_at', 'sort_order'], 'idx_manuf_active_sort_new');
        $this->safeAddIndex('manufacturers', ['sort_order', 'name'], 'idx_manuf_sort_name_new');
        
        // 4. Дополнительный индекс для product_attribute_values
        $this->safeAddIndex('product_attribute_values', ['attribute_id', 'value'], 'idx_pav_attr_val_new');
        
        // 5. Специальный составной индекс для оптимизированных запросов каталога
        $this->safeAddIndex('product_categories', ['category_id', 'product_id'], 'idx_pc_cat_prod_opt', true);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->safeDropIndex('products', 'idx_products_manuf_new');
        $this->safeDropIndex('products', 'idx_products_exists_opt');
        $this->safeDropIndex('manufacturers', 'idx_manuf_active_sort_new');
        $this->safeDropIndex('manufacturers', 'idx_manuf_sort_name_new');
        $this->safeDropIndex('product_attribute_values', 'idx_pav_attr_val_new');
        $this->safeDropIndex('product_categories', 'idx_pc_cat_prod_opt');
    }

    /**
     * Безопасно добавляет индекс, игнорируя дублирования
     */
    private function safeAddIndex(string $table, $columns, string $indexName, bool $skipIfExists = false): void
    {
        try {
            if ($skipIfExists && $this->hasIndex($table, $indexName)) {
                return;
            }
            
            $columnsList = is_array($columns) ? implode(',', $columns) : $columns;
            $columnsSql = is_array($columns) ? 
                '`' . implode('`, `', $columns) . '`' : 
                "`{$columns}`";
                
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
            
            echo "✓ Добавлен индекс {$indexName} на таблицу {$table}({$columnsList})\n";
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate key name')) {
                echo "→ Индекс {$indexName} уже существует в таблице {$table}\n";
            } else {
                // echo "✗ Ошибка при добавлении индекса {$indexName}: " . $e->getMessage() . "\n";
            }
        }
    }

    /**
     * Безопасно удаляет индекс
     */
    private function safeDropIndex(string $table, string $indexName): void
    {
        try {
            if ($this->hasIndex($table, $indexName)) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
                echo "✓ Удален индекс {$indexName} из таблицы {$table}\n";
            }
        } catch (\Exception $e) {
            echo "→ Индекс {$indexName} не существует в таблице {$table}\n";
        }
    }

    /**
     * Проверяет существование индекса
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        try {
            $result = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return count($result) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
};