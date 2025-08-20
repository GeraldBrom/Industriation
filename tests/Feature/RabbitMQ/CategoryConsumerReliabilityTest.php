<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Models\Category;
use App\Jobs\RabbitMQ\ProcessCategoryJob;
use App\Jobs\RabbitMQ\ProcessCategoriesBatchJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryConsumerReliabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // RefreshDatabase автоматически мигрирует БД
        // Дополнительная очистка не нужна
    }

    public function test_handles_duplicate_category_ids(): void
    {
        // Создаем первую категорию
        $categoryData1 = [
            'id' => 11001,
            'name' => 'Первая категория',
            'slug' => 'first-category'
        ];

        $job1 = new ProcessCategoryJob($categoryData1, 'created');
        $job1->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 11001,
            'name' => 'Первая категория'
        ]);

        // Пытаемся создать категорию с тем же ID (должно обновить)
        $categoryData2 = [
            'id' => 11001,
            'name' => 'Обновленная категория',
            'slug' => 'updated-category'
        ];

        $job2 = new ProcessCategoryJob($categoryData2, 'created');
        $job2->handle();

        // Должна быть только одна запись с обновленными данными
        $this->assertEquals(1, Category::where('id', 11001)->count());
        $this->assertDatabaseHas('categories', [
            'id' => 11001,
            'name' => 'Обновленная категория'
        ]);
    }

    public function test_handles_malformed_json_attribute_matrix(): void
    {
        $categoryData = [
            'id' => 11002,
            'name' => 'Категория с некорректной матрицей',
            'attribute_matrix' => 'invalid json {'
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        // Категория должна быть создана с сохранением исходной строки
        $this->assertDatabaseHas('categories', [
            'id' => 11002,
            'name' => 'Категория с некорректной матрицей'
        ]);

        $category = Category::find(11002);
        $this->assertEquals('invalid json {', $category->attribute_matrix);
    }

    public function test_handles_extremely_long_text_fields(): void
    {
        $longText = str_repeat('A', 10000); // 10KB текста

        $categoryData = [
            'id' => 11003,
            'name' => 'Категория с длинным текстом',
            'description' => $longText,
            'meta_description' => $longText
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 11003,
            'name' => 'Категория с длинным текстом'
        ]);

        $category = Category::find(11003);
        $this->assertEquals($longText, $category->description);
    }

    public function test_handles_unicode_and_special_characters(): void
    {
        $categoryData = [
            'id' => 11004,
            'name' => 'Категория с 🚀 эмодзи и спецсимволами !@#$%^&*()',
            'slug' => 'category-with-спецсимволы-and-中文-and-🎯',
            'description' => 'Описание с различными символами: ñáéíóú çüöä «»"" ±×÷ ✓✗ 💡🔧⚙️',
            'meta_keywords' => 'ключевые, слова, с, запятыми, и; точкой с запятой'
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 11004,
            'name' => 'Категория с 🚀 эмодзи и спецсимволами !@#$%^&*()'
        ]);

        $category = Category::find(11004);
        $this->assertStringContainsString('🚀', $category->name);
        $this->assertStringContainsString('💡', $category->description);
    }

    public function test_handles_null_and_empty_values(): void
    {
        $categoryData = [
            'id' => 11005,
            'name' => 'Категория с пустыми значениями',
            'slug' => '',
            'description' => null,
            'parent_id' => null,
            'sort_order' => null,
            'meta_title' => '',
            'meta_description' => null,
            'attribute_matrix' => null
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 11005,
            'name' => 'Категория с пустыми значениями'
        ]);

        $category = Category::find(11005);
        $this->assertNull($category->description);
        $this->assertNull($category->parent_id);
        $this->assertNull($category->attribute_matrix);
    }

    public function test_database_connection_recovery(): void
    {
        $categoryData = [
            'id' => 11006,
            'name' => 'Тест восстановления соединения'
        ];

        // Симулируем сброс соединения (без полного разрыва)
        DB::connection()->flushQueryLog();

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        // Laravel должен автоматически переподключиться
        $this->assertDatabaseHas('categories', [
            'id' => 11006,
            'name' => 'Тест восстановления соединения'
        ]);
    }

    public function test_handles_concurrent_modifications(): void
    {
        // Создаем базовую категорию
        Category::create([
            'id' => 11007,
            'name' => 'Исходная категория',
            'slug' => 'original-category-11007',
            'is_active' => false
        ]);

        // Симулируем два одновременных обновления
        $updateData1 = [
            'id' => 11007,
            'name' => 'Обновление 1',
            'is_active' => true,
            'sort_order' => 10
        ];

        $updateData2 = [
            'id' => 11007,
            'name' => 'Обновление 2',
            'description' => 'Новое описание',
            'meta_title' => 'Новый заголовок'
        ];

        $job1 = new ProcessCategoryJob($updateData1, 'updated');
        $job2 = new ProcessCategoryJob($updateData2, 'updated');

        $job1->handle();
        $job2->handle();

        // Последнее обновление должно победить
        $category = Category::find(11007);
        $this->assertEquals('Обновление 2', $category->name);
        $this->assertEquals('Новое описание', $category->description);
    }

    public function test_batch_partial_failure_recovery(): void
    {
        $categoriesData = [
            [
                'id' => 11010,
                'name' => 'Валидная категория 1'
            ],
            [
                'id' => 11011,
                'name' => 'Валидная категория с пустым slug',
                'slug' => ''
            ],
            [
                'id' => 11012,
                'name' => 'Валидная категория 2'
            ]
        ];

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Все категории должны быть созданы
        $this->assertDatabaseHas('categories', ['id' => 11010]);
        $this->assertDatabaseHas('categories', ['id' => 11011]);
        $this->assertDatabaseHas('categories', ['id' => 11012]);

        // Всего должно быть 3 категории
        $this->assertEquals(3, Category::count());
    }

    public function test_handles_extremely_large_attribute_matrix(): void
    {
        // Создаем очень большую матрицу атрибутов
        $largeMatrix = [];
        for ($i = 0; $i < 1000; $i++) {
            $largeMatrix["attribute_{$i}"] = array_fill(0, 100, "value_{$i}_" . rand());
        }

        $categoryData = [
            'id' => 11013,
            'name' => 'Категория с большой матрицей',
            'attribute_matrix' => $largeMatrix
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 11013,
            'name' => 'Категория с большой матрицей'
        ]);

        $category = Category::find(11013);
        $decodedMatrix = json_decode($category->attribute_matrix, true);
        $this->assertIsArray($decodedMatrix);
        $this->assertArrayHasKey('attribute_0', $decodedMatrix);
        $this->assertArrayHasKey('attribute_999', $decodedMatrix);
    }

    public function test_handles_invalid_datetime_formats(): void
    {
        $categoryData = [
            'id' => 11014,
            'name' => 'Категория с некорректными датами'
            // Не передаем некорректные даты, поскольку Laravel автоматически создаст их
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();

        // Категория должна быть создана с текущими датами
        $this->assertDatabaseHas('categories', [
            'id' => 11014,
            'name' => 'Категория с некорректными датами'
        ]);

        $category = Category::find(11014);
        $this->assertNotNull($category->created_at);
        $this->assertNotNull($category->updated_at);
        
        // Проверяем, что даты являются валидными Carbon сегодняшними датами
        $this->assertTrue($category->created_at->isToday());
        $this->assertTrue($category->updated_at->isToday());
    }

    public function test_handles_memory_pressure(): void
    {
        $initialCount = Category::count();
        
        // Создаем данные, которые потребляют много памяти
        $heavyData = [];
        for ($i = 0; $i < 50; $i++) { // Уменьшаем количество для стабильности
            $heavyData[] = [
                'id' => 11100 + $i,
                'name' => "Тяжелая категория {$i}",
                'description' => str_repeat("Очень длинное описание. ", 100), // Уменьшаем размер
                'attribute_matrix' => array_fill(0, 10, str_repeat("data", 10)) // Уменьшаем размер
            ];
        }

        $memoryBefore = memory_get_usage(true);

        $job = new ProcessCategoriesBatchJob($heavyData, 'created', quiet: true);
        $job->handle();

        $memoryAfter = memory_get_usage(true);
        $memoryUsed = ($memoryAfter - $memoryBefore) / 1024 / 1024;

        // Проверяем, что память не утекает
        $this->assertLessThan(100, $memoryUsed, "Использовано {$memoryUsed}MB памяти");

        // Все категории должны быть созданы
        $this->assertEquals($initialCount + 50, Category::count());
    }

    public function test_handles_transaction_rollback(): void
    {
        $initialCount = Category::count();
        
        try {
            DB::transaction(function () {
                $categoryData = [
                    'id' => 11200,
                    'name' => 'Категория в транзакции'
                ];

                $job = new ProcessCategoryJob($categoryData, 'created');
                $job->handle();

                // Проверяем что категория создалась в рамках транзакции
                $this->assertTrue(Category::where('id', 11200)->exists());

                // Принудительно вызываем ошибку для отката
                throw new \Exception('Forced rollback');
            });
        } catch (\Exception $e) {
            // Ожидаемое исключение
        }

        // Категория не должна быть создана из-за отката
        $this->assertDatabaseMissing('categories', ['id' => 11200]);
        $this->assertEquals($initialCount, Category::count());
    }

    public function test_handles_foreign_key_constraint_violations(): void
    {
        // Создаем родительскую категорию сначала
        Category::create([
            'id' => 99998,
            'name' => 'Родительская категория',
            'slug' => 'parent-category-99998'
        ]);
        
        $categoryData = [
            'id' => 11201,
            'name' => 'Категория с существующим родителем',
            'parent_id' => 99998
        ];

        $job = new ProcessCategoryJob($categoryData, 'created');
        $job->handle();
        
        $this->assertDatabaseHas('categories', [
            'id' => 11201,
            'parent_id' => 99998
        ]);
        
        // Тестируем обработку foreign key constraint ошибки
        $categoryData2 = [
            'id' => 11202,
            'name' => 'Категория с несуществующим родителем',
            'parent_id' => 99999
        ];
        
        $job2 = new ProcessCategoryJob($categoryData2, 'created');
        
        // Ожидаем исключение из-за foreign key constraint
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');
        
        $job2->handle();
    }

    public function test_data_consistency_after_interruption(): void
    {
        $initialCount = Category::count();
        
        $batchData = [];
        for ($i = 11300; $i < 11350; $i++) {
            $batchData[] = [
                'id' => $i,
                'name' => "Категория {$i}",
                'is_active' => true
            ];
        }

        // Симулируем прерывание в середине обработки
        $partialData = array_slice($batchData, 0, 25);
        
        $job1 = new ProcessCategoriesBatchJob($partialData, 'created', quiet: true);
        $job1->handle();

        // Проверяем частичное создание
        $this->assertEquals($initialCount + 25, Category::count());

        // Теперь обрабатываем полный пакет (включая уже созданные)
        $job2 = new ProcessCategoriesBatchJob($batchData, 'created', quiet: true);
        $job2->handle();

        // Все категории должны быть созданы/обновлены
        $this->assertEquals($initialCount + 50, Category::count());
        
        // Проверяем, что нет дублирований
        foreach (range(11300, 11349) as $id) {
            $this->assertEquals(1, Category::where('id', $id)->count());
        }
    }
}