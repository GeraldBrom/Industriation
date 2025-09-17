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
        // Специальный составной индекс для нашего оптимизированного запроса производителей
        // Этот индекс покрывает: WHERE + JOIN + GROUP BY для подсчета продуктов
        
        $this->safeAddIndex(
            'products', 
            ['is_active', 'deleted_at', 'manufacturer_id', 'id'], 
            'idx_products_manufacturer_optimized'
        );
        
        // Дополнительный индекс для product_categories для ускорения JOIN
        $this->safeAddIndex(
            'product_categories', 
            ['category_id', 'product_id'], 
            'idx_pc_category_product_fast',
            true
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->safeDropIndex('products', 'idx_products_manufacturer_optimized');
        $this->safeDropIndex('product_categories', 'idx_pc_category_product_fast');
    }

    /**
     * Безопасно добавляет индекс
     */
    private function safeAddIndex(string $table, array $columns, string $indexName, bool $skipIfExists = false): void
    {
        try {
            if ($skipIfExists && $this->hasIndex($table, $indexName)) {
                echo "→ Индекс {$indexName} уже существует в таблице {$table}\n";
                return;
            }
            
            $columnsSql = '`' . implode('`, `', $columns) . '`';
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
            
            echo "✓ Добавлен составной индекс {$indexName} на {$table}(" . implode(', ', $columns) . ")\n";
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate key name')) {
                echo "→ Индекс {$indexName} уже существует в таблице {$table}\n";
            } else {
                // echo "✗ Ошибка при добавлении индекса {$indexName}: " . $e->getMessage() . "\n";
                // Не прерываем выполнение, продолжаем с другими индексами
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
            echo "→ Не удалось удалить индекс {$indexName}: " . $e->getMessage() . "\n";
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