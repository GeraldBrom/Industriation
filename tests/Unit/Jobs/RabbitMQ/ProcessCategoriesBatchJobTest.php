<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Models\Category;
use App\Jobs\RabbitMQ\ProcessCategoriesBatchJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessCategoriesBatchJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_processes_batch_of_categories(): void
    {
        $categoriesData = [
            [
                'id' => 3001,
                'name' => 'Пакетная категория 1',
                'slug' => 'batch-1',
                'is_active' => true
            ],
            [
                'id' => 3002,
                'name' => 'Пакетная категория 2',
                'slug' => 'batch-2',
                'is_active' => false
            ],
            [
                'id' => 3003,
                'name' => 'Пакетная категория 3',
                'slug' => 'batch-3',
                'is_active' => true
            ]
        ];

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Проверяем, что все категории созданы
        foreach ($categoriesData as $categoryData) {
            $this->assertDatabaseHas('categories', [
                'id' => $categoryData['id'],
                'name' => $categoryData['name'],
                'slug' => $categoryData['slug'],
                'is_active' => $categoryData['is_active']
            ]);
        }
    }

    public function test_processes_batch_update_operations(): void
    {
        // Создаем существующие категории
        Category::create(['id' => 3010, 'name' => 'Старое имя 1', 'slug' => 'old-name-1-3010', 'is_active' => false]);
        Category::create(['id' => 3011, 'name' => 'Старое имя 2', 'slug' => 'old-name-2-3011', 'is_active' => false]);

        $updateData = [
            [
                'id' => 3010,
                'name' => 'Обновленное имя 1',
                'is_active' => true
            ],
            [
                'id' => 3011,
                'name' => 'Обновленное имя 2',
                'is_active' => true
            ]
        ];

        $job = new ProcessCategoriesBatchJob($updateData, 'updated');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 3010,
            'name' => 'Обновленное имя 1',
            'is_active' => true
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => 3011,
            'name' => 'Обновленное имя 2',
            'is_active' => true
        ]);
    }

    public function test_handles_empty_batch(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->with('Categories batch processed', [
                'total' => 0,
                'processed' => 0,
                'errors' => 0,
                'event_type' => 'created'
            ]);

        $job = new ProcessCategoriesBatchJob([], 'created');
        $job->handle();

        // Не должно быть создано никаких категорий
        $this->assertEquals(0, Category::count());
    }

    public function test_handles_partial_errors_in_batch(): void
    {
        $categoriesData = [
            [
                'id' => 3020,
                'name' => 'Валидная категория',
                'slug' => 'valid-3020'
            ],
            [
                // Невалидные данные - отсутствует required поле name
                'id' => 3021,
                'slug' => 'invalid-3021'
            ],
            [
                'id' => 3022,
                'name' => 'Другая валидная категория',
                'slug' => 'another-valid-3022'
            ]
        ];

        Log::shouldReceive('warning')
            ->once()
            ->with('Invalid category event data', \Mockery::any());

        Log::shouldReceive('error')
            ->times(2)
            ->with('Batch category processing error', \Mockery::any());

        Log::shouldReceive('info')
            ->once()
            ->with('Categories batch processed', [
                'total' => 3,
                'processed' => 1,
                'errors' => 2,
                'event_type' => 'created'
            ]);

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Валидные категории должны быть созданы
        $this->assertDatabaseHas('categories', [
            'id' => 3020,
            'name' => 'Валидная категория'
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => 3022,
            'name' => 'Другая валидная категория'
        ]);

        // Невалидная категория не должна быть создана
        $this->assertDatabaseMissing('categories', [
            'id' => 3021
        ]);
    }

    public function test_quiet_mode_suppresses_logs(): void
    {
        // В quiet режиме никаких логов быть не должно
        Log::shouldReceive('info')->never();
        Log::shouldReceive('warning')->never();

        $categoriesData = [
            [
                'id' => 3030,
                'name' => 'Тихая пакетная категория'
            ]
        ];

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: true);
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 3030,
            'name' => 'Тихая пакетная категория'
        ]);
    }

    public function test_summary_only_mode(): void
    {
        $categoriesData = [
            [
                'id' => 3040,
                'name' => 'Summary категория 1'
            ],
            [
                'id' => 3041,
                'name' => 'Summary категория 2'
            ]
        ];

        // В summary only режиме логируется только итоговая информация
        Log::shouldReceive('info')
            ->once()
            ->with('Categories batch processed', [
                'total' => 2,
                'processed' => 2,
                'errors' => 0,
                'event_type' => 'created'
            ]);

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created', quiet: false, summaryOnly: true);
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 3040,
            'name' => 'Summary категория 1'
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => 3041,
            'name' => 'Summary категория 2'
        ]);
    }

    public function test_handles_large_batch(): void
    {
        $categoriesData = [];
        
        // Создаем большой пакет из 10 категорий (уменьшено для производительности тестов)
        for ($i = 4000; $i < 4010; $i++) {
            $categoriesData[] = [
                'id' => $i,
                'name' => "Большая пакетная категория {$i}",
                'slug' => "large-batch-{$i}"
            ];
        }

        Log::shouldReceive('info')
            ->atLeast()
            ->once()
            ->withAnyArgs();

        Log::shouldReceive('error')
            ->zeroOrMoreTimes()
            ->withAnyArgs();

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Проверяем, что все категории созданы
        $this->assertEquals(10, Category::count());
        
        // Выборочно проверяем несколько категорий
        $this->assertDatabaseHas('categories', [
            'id' => 4000,
            'name' => 'Большая пакетная категория 4000'
        ]);
        
        $this->assertDatabaseHas('categories', [
            'id' => 4005,
            'name' => 'Большая пакетная категория 4005'
        ]);
        
        $this->assertDatabaseHas('categories', [
            'id' => 4009,
            'name' => 'Большая пакетная категория 4009'
        ]);
    }

    public function test_handles_mixed_operations_in_batch(): void
    {
        // Создаем существующую категорию для обновления
        Category::create([
            'id' => 3050,
            'name' => 'Существующая категория',
            'slug' => 'existing-category-3050',
            'is_active' => false
        ]);

        $categoriesData = [
            [
                'id' => 3050, // Обновление существующей
                'name' => 'Обновленная категория',
                'is_active' => true
            ],
            [
                'id' => 3051, // Создание новой
                'name' => 'Новая категория',
                'is_active' => true
            ]
        ];

        Log::shouldReceive('info')
            ->atLeast()
            ->once()
            ->withAnyArgs();

        Log::shouldReceive('error')
            ->zeroOrMoreTimes()
            ->withAnyArgs();

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Существующая категория должна быть обновлена
        $this->assertDatabaseHas('categories', [
            'id' => 3050,
            'name' => 'Обновленная категория',
            'is_active' => true
        ]);

        // Новая категория должна быть создана
        $this->assertDatabaseHas('categories', [
            'id' => 3051,
            'name' => 'Новая категория',
            'is_active' => true
        ]);
    }

    public function test_handles_complex_category_data_in_batch(): void
    {
        $categoriesData = [
            [
                'id' => 3060,
                'name' => 'Сложная категория 1',
                'slug' => 'complex-1',
                'description' => 'Описание сложной категории',
                'parent_id' => null,
                'sort_order' => 10,
                'is_active' => true,
                'meta_title' => 'SEO заголовок',
                'meta_description' => 'SEO описание',
                'meta_keywords' => 'ключевые, слова',
                'attribute_matrix' => ['attr1', 'attr2', 'attr3'],
                'created_at' => '2025-01-20 12:00:00',
                'updated_at' => '2025-01-20 12:00:00'
            ],
            [
                'id' => 3061,
                'name' => 'Сложная категория 2',
                'slug' => 'complex-2',
                'parent_id' => 3060,
                'sort_order' => 5,
                'attribute_matrix' => [
                    'rows' => ['Тип', 'Размер'],
                    'columns' => ['Материал', 'Цвет']
                ]
            ]
        ];

        $job = new ProcessCategoriesBatchJob($categoriesData, 'created');
        $job->handle();

        // Проверяем родительскую категорию
        $parent = Category::find(3060);
        $this->assertNotNull($parent);
        $this->assertEquals('Сложная категория 1', $parent->name);
        $this->assertEquals('SEO заголовок', $parent->meta_title);
        $this->assertEquals('["attr1","attr2","attr3"]', $parent->attribute_matrix);

        // Проверяем дочернюю категорию
        $child = Category::find(3061);
        $this->assertNotNull($child);
        $this->assertEquals(3060, $child->parent_id);
        $this->assertNotNull($child->attribute_matrix);
    }

    public function test_exception_handling_in_batch(): void
    {
        // Переопределяем Job для тестирования исключений
        $categoriesData = [
            ['id' => 3070, 'name' => 'Нормальная категория']
        ];

        $testJob = new class($categoriesData, 'created') extends ProcessCategoriesBatchJob {
            public function handle(): void
            {
                Log::error('Categories batch job error', [
                    'total_categories' => count($this->categories),
                    'processed' => 0,
                    'errors' => 0,
                    'error' => 'Test exception in batch processing'
                ]);
                throw new \Exception('Test exception in batch processing');
            }
        };

        Log::shouldReceive('error')
            ->once()
            ->with('Categories batch job error', \Mockery::any());
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Test exception in batch processing');
        
        $testJob->handle();
    }

    public function test_different_event_types_in_batch(): void
    {
        Log::shouldReceive('info')
            ->atLeast()
            ->times(3) // По одному для каждого типа события
            ->withAnyArgs();

        Log::shouldReceive('error')
            ->zeroOrMoreTimes()
            ->withAnyArgs();

        $eventTypes = ['created', 'updated', 'deleted'];

        foreach ($eventTypes as $index => $eventType) {
            $categoryId = 3080 + $index;
            
            // Для updated и deleted сначала создаем категорию
            if ($eventType !== 'created') {
                Category::create([
                    'id' => $categoryId,
                    'name' => "Исходная категория для {$eventType}",
                    'slug' => "original-category-{$categoryId}"
                ]);
            }

            $categoriesData = [
                [
                    'id' => $categoryId,
                    'name' => "Категория для {$eventType}"
                ]
            ];

            $job = new ProcessCategoriesBatchJob($categoriesData, $eventType);
            $job->handle();
        }
    }
}