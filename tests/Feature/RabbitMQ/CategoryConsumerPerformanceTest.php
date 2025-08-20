<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Models\Category;
use App\Jobs\RabbitMQ\ProcessCategoryJob;
use App\Jobs\RabbitMQ\ProcessCategoriesBatchJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryConsumerPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_category_processing_performance(): void
    {
        $categoryData = [
            'id' => 5001,
            'name' => 'Тест производительности',
            'slug' => 'performance-test',
            'description' => 'Описание для теста производительности',
            'is_active' => true,
            'meta_title' => 'SEO заголовок',
            'meta_description' => 'SEO описание',
            'attribute_matrix' => ['attr1', 'attr2', 'attr3']
        ];

        $startTime = microtime(true);
        
        $job = new ProcessCategoryJob($categoryData, 'created', quiet: true, summaryOnly: true);
        $job->handle();
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // в миллисекундах

        // Проверяем, что обработка одной категории занимает менее 100ms
        $this->assertLessThan(100, $executionTime, 
            "Обработка одной категории заняла {$executionTime}ms, что превышает лимит 100ms");

        $this->assertDatabaseHas('categories', [
            'id' => 5001,
            'name' => 'Тест производительности'
        ]);
    }

    public function test_batch_processing_performance(): void
    {
        $batchSize = 100;
        $categoriesData = [];

        // Генерируем пакет категорий
        for ($i = 5100; $i < 5100 + $batchSize; $i++) {
            $categoriesData[] = [
                'id' => $i,
                'name' => "Пакетная категория {$i}",
                'slug' => "batch-category-{$i}",
                'description' => "Описание для категории {$i}",
                'is_active' => true,
                'sort_order' => $i % 10,
                'attribute_matrix' => ["attr{$i}", "type{$i}"]
            ];
        }

        $startTime = microtime(true);
        
        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
        $job->handle();
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // в миллисекундах

        // Проверяем, что обработка 100 категорий занимает менее 5 секунд
        $this->assertLessThan(5000, $executionTime, 
            "Обработка {$batchSize} категорий заняла {$executionTime}ms, что превышает лимит 5000ms");

        // Проверяем среднее время на одну категорию
        $avgTimePerCategory = $executionTime / $batchSize;
        $this->assertLessThan(50, $avgTimePerCategory,
            "Среднее время обработки одной категории в пакете: {$avgTimePerCategory}ms, лимит: 50ms");

        // Проверяем, что все категории созданы
        $this->assertEquals($batchSize, Category::count());
    }

    public function test_memory_usage_during_batch_processing(): void
    {
        $batchSize = 500;
        $categoriesData = [];

        // Генерируем большой пакет категорий
        for ($i = 5500; $i < 5500 + $batchSize; $i++) {
            $categoriesData[] = [
                'id' => $i,
                'name' => "Память тест категория {$i}",
                'slug' => "memory-test-{$i}",
                'description' => str_repeat("Большое описание для категории {$i}. ", 10),
                'is_active' => true,
                'attribute_matrix' => array_fill(0, 20, "attr_{$i}_{rand()}")
            ];
        }

        $memoryBefore = memory_get_usage(true);
        
        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
        $job->handle();
        
        $memoryAfter = memory_get_usage(true);
        $memoryUsed = ($memoryAfter - $memoryBefore) / 1024 / 1024; // в МБ

        // Проверяем, что использование памяти не превышает 50MB для 500 категорий
        $this->assertLessThan(50, $memoryUsed,
            "Использование памяти для {$batchSize} категорий: {$memoryUsed}MB, лимит: 50MB");

        // Проверяем, что все категории созданы
        $this->assertEquals($batchSize, Category::count());
    }

    public function test_database_transaction_performance(): void
    {
        $batchSize = 200;
        $categoriesData = [];

        for ($i = 6000; $i < 6000 + $batchSize; $i++) {
            $categoriesData[] = [
                'id' => $i,
                'name' => "Транзакция тест {$i}",
                'slug' => "transaction-test-{$i}"
            ];
        }

        $startTime = microtime(true);
        
        DB::transaction(function () use ($categoriesData) {
            $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
            $job->handle();
        });
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;

        // Проверяем, что транзакция с 200 категориями выполняется быстро
        $this->assertLessThan(3000, $executionTime,
            "Транзакция с {$batchSize} категориями заняла {$executionTime}ms, лимит: 3000ms");

        $this->assertEquals($batchSize, Category::count());
    }

    public function test_concurrent_category_processing(): void
    {
        $processes = 3;
        $categoriesPerProcess = 50;
        
        $allExecutionTimes = [];

        for ($process = 0; $process < $processes; $process++) {
            $categoriesData = [];
            $baseId = 7000 + ($process * $categoriesPerProcess);
            
            for ($i = 0; $i < $categoriesPerProcess; $i++) {
                $categoriesData[] = [
                    'id' => $baseId + $i,
                    'name' => "Параллельная категория P{$process}-{$i}",
                    'slug' => "parallel-p{$process}-{$i}"
                ];
            }

            $startTime = microtime(true);
            
            $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
            $job->handle();
            
            $endTime = microtime(true);
            $allExecutionTimes[] = ($endTime - $startTime) * 1000;
        }

        // Проверяем, что каждый процесс выполнился быстро
        foreach ($allExecutionTimes as $index => $executionTime) {
            $this->assertLessThan(2000, $executionTime,
                "Процесс {$index} занял {$executionTime}ms, лимит: 2000ms");
        }

        // Проверяем общее количество созданных категорий
        $expectedTotal = $processes * $categoriesPerProcess;
        $this->assertEquals($expectedTotal, Category::count());
    }

    public function test_update_performance_on_existing_categories(): void
    {
        $categoryCount = 300;
        
        // Сначала создаем категории
        $existingCategories = [];
        for ($i = 8000; $i < 8000 + $categoryCount; $i++) {
            $existingCategories[] = [
                'id' => $i,
                'name' => "Существующая категория {$i}",
                'slug' => "existing-{$i}",
                'is_active' => false
            ];
        }

        $createJob = new ProcessCategoriesBatchJob($existingCategories, 'created', quiet: true, summaryOnly: true);
        $createJob->handle();

        // Теперь тестируем производительность обновления
        $updateData = [];
        for ($i = 8000; $i < 8000 + $categoryCount; $i++) {
            $updateData[] = [
                'id' => $i,
                'name' => "Обновленная категория {$i}",
                'slug' => "updated-{$i}",
                'is_active' => true,
                'description' => "Новое описание для {$i}"
            ];
        }

        $startTime = microtime(true);
        
        $updateJob = new ProcessCategoriesBatchJob($updateData, 'updated', quiet: true, summaryOnly: true);
        $updateJob->handle();
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;

        // Проверяем производительность обновления
        $this->assertLessThan(4000, $executionTime,
            "Обновление {$categoryCount} категорий заняло {$executionTime}ms, лимит: 4000ms");

        // Проверяем, что обновления применились
        $updatedCount = Category::where('is_active', true)->count();
        $this->assertEquals($categoryCount, $updatedCount);
    }

    public function test_complex_attribute_matrix_performance(): void
    {
        $categoryCount = 100;
        $categoriesData = [];

        for ($i = 9000; $i < 9000 + $categoryCount; $i++) {
            $complexMatrix = [
                'rows' => ['Производитель', 'Тип', 'Серия', 'Модель'],
                'columns' => ['Размер', 'Материал', 'Цвет', 'Вес'],
                'filters' => [
                    'price_range' => ['min' => 100, 'max' => 5000],
                    'availability' => ['in_stock', 'on_order'],
                    'categories' => array_fill(0, 10, "cat_${i}_" . rand(1000, 9999))
                ],
                'metadata' => [
                    'created_by' => 'system',
                    'version' => '1.0',
                    'last_modified' => date('Y-m-d H:i:s'),
                    'tags' => array_fill(0, 15, "tag_${i}_" . rand(100, 999))
                ]
            ];

            $categoriesData[] = [
                'id' => $i,
                'name' => "Сложная матрица категория {$i}",
                'slug' => "complex-matrix-{$i}",
                'attribute_matrix' => $complexMatrix,
                'description' => str_repeat("Сложное описание для категории {$i}. ", 20)
            ];
        }

        $startTime = microtime(true);
        
        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
        $job->handle();
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;

        // Проверяем производительность со сложными данными
        $this->assertLessThan(5000, $executionTime,
            "Обработка {$categoryCount} категорий со сложными матрицами заняла {$executionTime}ms, лимит: 5000ms");

        // Проверяем корректность сохранения сложных данных
        $category = Category::find(9000);
        $this->assertNotNull($category);
        
        $decodedMatrix = json_decode($category->attribute_matrix, true);
        $this->assertIsArray($decodedMatrix);
        $this->assertArrayHasKey('rows', $decodedMatrix);
        $this->assertArrayHasKey('metadata', $decodedMatrix);
    }

    public function test_stress_test_with_large_dataset(): void
    {
        $this->markTestSkipped('Stress test - раскомментировать для полного тестирования производительности');
        
        $largeDatasetSize = 1000;
        $categoriesData = [];

        for ($i = 10000; $i < 10000 + $largeDatasetSize; $i++) {
            $categoriesData[] = [
                'id' => $i,
                'name' => "Стресс тест категория {$i}",
                'slug' => "stress-test-{$i}",
                'description' => str_repeat("Большое описание. ", 50),
                'attribute_matrix' => array_fill(0, 50, "stress_attr_{$i}_" . rand()),
                'meta_description' => str_repeat("SEO описание. ", 30)
            ];
        }

        $startTime = microtime(true);
        $memoryBefore = memory_get_usage(true);
        
        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true, summaryOnly: true);
        $job->handle();
        
        $endTime = microtime(true);
        $memoryAfter = memory_get_usage(true);
        
        $executionTime = ($endTime - $startTime) * 1000;
        $memoryUsed = ($memoryAfter - $memoryBefore) / 1024 / 1024;

        // Стресс-тест лимиты
        $this->assertLessThan(15000, $executionTime, // 15 секунд
            "Стресс-тест {$largeDatasetSize} категорий занял {$executionTime}ms");
        
        $this->assertLessThan(200, $memoryUsed, // 200MB
            "Стресс-тест использовал {$memoryUsed}MB памяти");

        $this->assertEquals($largeDatasetSize, Category::count());
    }
}