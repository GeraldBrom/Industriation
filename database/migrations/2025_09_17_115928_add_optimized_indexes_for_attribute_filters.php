<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Добавляет оптимизированные индексы для улучшенных запросов фильтров атрибутов.
     * Эти индексы поддерживают оптимизированные EXISTS подзапросы вместо вложенных whereHas.
     */
    public function up(): void
    {
        // 1. Составной индекс для product_attribute_filters - первый подзапрос в getAttributeGroups()
        $this->safeAddIndex(
            'product_attribute_filters', 
            ['attribute_group_id', 'category_id', 'is_active', 'deleted_at'], 
            'idx_paf_group_cat_active_del'
        );
        
        // 2. Составной индекс для product_attributes - второй подзапрос в getAttributeGroups()
        $this->safeAddIndex(
            'product_attributes', 
            ['group_id', 'is_active', 'is_filterable', 'deleted_at'], 
            'idx_pa_group_active_filt_del'
        );
        
        // 3. Оптимизированный индекс для product_attribute_values - поддерживает JOIN в getAttributeGroups()
        $this->safeAddIndex(
            'product_attribute_values', 
            ['attribute_id', 'product_id'], 
            'idx_pav_attr_prod_fast'
        );
        
        // 4. Составной индекс для products - поддерживает фильтрацию активных неудаленных продуктов
        $this->safeAddIndex(
            'products', 
            ['is_active', 'deleted_at', 'id'], 
            'idx_products_active_del_id'
        );
        
        // 5. Дополнительный индекс для getAttributeValues() - покрывающий запрос для VALUE извлечения
        try {
            DB::statement('CREATE INDEX idx_pav_coalesce_covering ON product_attribute_values (attribute_id, product_id, value(100), value_from(100), value_to(100))');
            echo "✓ Добавлен покрывающий индекс idx_pav_coalesce_covering для оптимизации COALESCE запросов\n";
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate key name')) {
                echo "→ Индекс idx_pav_coalesce_covering уже существует\n";
            } else {
                // echo "✗ Ошибка при добавлении индекса idx_pav_coalesce_covering: " . $e->getMessage() . "\n";
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->safeDropIndex('product_attribute_filters', 'idx_paf_group_cat_active_del');
        $this->safeDropIndex('product_attributes', 'idx_pa_group_active_filt_del');
        $this->safeDropIndex('product_attribute_values', 'idx_pav_attr_prod_fast');
        $this->safeDropIndex('products', 'idx_products_active_del_id');
        
        try {
            DB::statement('DROP INDEX idx_pav_coalesce_covering ON product_attribute_values');
            echo "✓ Удален индекс idx_pav_coalesce_covering\n";
        } catch (\Exception $e) {
            echo "→ Не удалось удалить индекс idx_pav_coalesce_covering: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Безопасно добавляет индекс
     */
    private function safeAddIndex(string $table, array $columns, string $indexName): void
    {
        try {
            if ($this->hasIndex($table, $indexName)) {
                echo "→ Индекс {$indexName} уже существует в таблице {$table}\n";
                return;
            }
            
            $columnsSql = '`' . implode('`, `', $columns) . '`';
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
            
            echo "✓ Добавлен индекс {$indexName} на {$table}(" . implode(', ', $columns) . ")\n";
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