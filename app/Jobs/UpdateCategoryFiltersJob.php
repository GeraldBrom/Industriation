<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Exception;

class UpdateCategoryFiltersJob implements ShouldQueue
{
    use Queueable;

    public int $categoryId;

    /**
     * Create a new job instance.
     */
    public function __construct(
        int $categoryId
    ) {
        $this->categoryId = $categoryId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::transaction(function () {
            // Очищаем старый кэш для категории
            DB::table('category_filters_cache')
                ->where('category_id', $this->categoryId)
                ->delete();

            // Строим новый кэш фильтров
            $filters = DB::table('product_attribute_values as pav')
                ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
                ->join('products as p', 'pav.product_id', '=', 'p.id')
                ->join('product_categories as pc', 'p.id', '=', 'pc.product_id')
                ->where('pc.category_id', $this->categoryId)
                ->where('p.status', true)
                ->where('pa.is_filterable', true) // только фильтруемые атрибуты
                ->select(
                    DB::raw($this->categoryId . ' as category_id'),
                    'pav.attribute_id',
                    'pav.value_from as filter_value',
                    DB::raw('COUNT(*) as products_count'),
                    DB::raw('CASE 
                        WHEN pa.is_range = 1 THEN "range"
                        WHEN pa.type = "number" THEN "number"
                        ELSE "text"
                    END as value_type'),
                    DB::raw('MIN(CAST(pav.value_from AS DECIMAL)) as min_value'),
                    DB::raw('MAX(CAST(pav.value_to AS DECIMAL)) as max_value')
                )
                ->whereNotNull('pav.value_from')
                ->groupBy('pav.attribute_id', 'pav.value_from')
                ->having('products_count', '>', 0)
                ->get();

            // Массовая вставка новых данных
            if ($filters->isNotEmpty()) {
                foreach ($filters->chunk(1000) as $chunk) {
                    DB::table('category_filters_cache')->insert(
                        $chunk->map(function ($filter) {
                            return [
                                'category_id' => $filter->category_id,
                                'attribute_id' => $filter->attribute_id,
                                'filter_value' => $filter->filter_value,
                                'products_count' => $filter->products_count,
                                'value_type' => $filter->value_type,
                                'min_value' => $filter->min_value,
                                'max_value' => $filter->max_value,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        })->toArray()
                    );
                }
            }
        });

        // Очищаем связанные кэши
        Cache::forget("category_filters_{$this->categoryId}");
        
        // Проверяем поддержку cache tagging перед использованием
        try {
            if (method_exists(Cache::getStore(), 'tags')) {
                Cache::tags(["category_{$this->categoryId}"])->flush();
            }
        } catch (Exception $e) {
            // Cache driver не поддерживает tagging - просто очищаем конкретные ключи
            $keys = [
                "category_products_{$this->categoryId}",
                "category_attributes_{$this->categoryId}",
                "category_filters_cache_{$this->categoryId}"
            ];
            
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        }
    }
}
