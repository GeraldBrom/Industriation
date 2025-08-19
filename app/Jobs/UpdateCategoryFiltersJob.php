<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class UpdateCategoryFiltersJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private int $categoryId
    ) {}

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
            $filters = DB::table('product_attribute_values_optimized as pavo')
                ->join('product_attributes as pa', 'pavo.attribute_id', '=', 'pa.id')
                ->join('products as p', 'pavo.product_id', '=', 'p.id')
                ->where('pavo.category_id', $this->categoryId)
                ->where('p.status', true)
                ->where('pa.is_filterable', true) // только фильтруемые атрибуты
                ->select(
                    'pavo.category_id',
                    'pavo.attribute_id',
                    'pavo.meta_value as filter_value',
                    DB::raw('COUNT(*) as products_count'),
                    DB::raw('CASE 
                        WHEN pavo.meta_value_num IS NOT NULL THEN "number"
                        WHEN pavo.range_from IS NOT NULL OR pavo.range_to IS NOT NULL THEN "range"
                        ELSE "text"
                    END as value_type'),
                    DB::raw('MIN(pavo.meta_value_num) as min_value'),
                    DB::raw('MAX(pavo.meta_value_num) as max_value')
                )
                ->whereNotNull('pavo.meta_value')
                ->groupBy('pavo.category_id', 'pavo.attribute_id', 'pavo.meta_value')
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
        Cache::tags(["category_{$this->categoryId}"])->flush();
    }
}
