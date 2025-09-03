<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterGenerateCommandTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product1;
    private Product $product2;
    private ProductAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTestData();
    }

    private function createTestData(): void
    {
        $this->category = Category::factory()->create(['name' => 'Тестовая категория']);
        
        $this->product1 = Product::factory()->create(['name' => 'Продукт 1']);
        $this->product2 = Product::factory()->create(['name' => 'Продукт 2']);
        
        $this->attribute = ProductAttribute::factory()->create(['name' => 'Мощность']);
        
        // Привязываем продукты к категории
        ProductCategory::factory()->create([
            'product_id' => $this->product1->id,
            'category_id' => $this->category->id
        ]);
        ProductCategory::factory()->create([
            'product_id' => $this->product2->id,
            'category_id' => $this->category->id
        ]);

        // Создаем атрибуты продуктов с одинаковой единицей измерения
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product1->id,
            'unit' => 'Вт',
            'value_from' => '100',
            'value_to' => null,
            'value' => '100 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product2->id,
            'unit' => 'Вт',
            'value_from' => '200',
            'value_to' => null,
            'value' => '200 Вт'
        ]);
    }

    public function test_command_generates_filters_successfully()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--mode' => '100-percent'
        ])
        ->expectsOutput('🚀 Универсальная генерация фильтров')
        ->assertExitCode(0);

        // Проверяем, что фильтр создался
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id,
            'name' => 'Мощность (Вт)', // С единицей измерения
            'is_active' => true
        ]);
    }

    public function test_command_dry_run_does_not_create_filters()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--dry-run' => true
        ])
        ->assertExitCode(0);

        // Проверяем, что фильтр НЕ создался
        $this->assertDatabaseMissing('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id
        ]);
    }

    public function test_command_skips_category_without_products()
    {
        $emptyCategory = Category::factory()->create(['name' => 'Пустая категория']);

        $this->artisan('filters:generate', ['category_id' => $emptyCategory->id])
            ->expectsOutputToContain('Нет продуктов')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('product_attribute_filters', [
            'category_id' => $emptyCategory->id
        ]);
    }

    public function test_command_respects_force_option()
    {
        // Создаем существующий фильтр
        $existingFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id,
            'name' => 'Старый фильтр'
        ]);

        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--force' => true
        ])
        ->assertExitCode(0);

        // Проверяем, что старый фильтр заменен
        $this->assertDatabaseMissing('product_attribute_filters', [
            'id' => $existingFilter->id
        ]);

        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id,
            'name' => 'Мощность (Вт)'
        ]);
    }

    public function test_command_skips_existing_filters_when_not_force()
    {
        // Создаем существующий фильтр
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id,
            'is_active' => true
        ]);

        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--force' => false
        ])
        ->expectsOutputToContain('Уже есть')
        ->assertExitCode(0);
    }

    public function test_command_works_with_different_modes()
    {
        $modes = ['smart', 'direct', '100-percent'];

        foreach ($modes as $mode) {
            // Очищаем фильтры перед каждым тестом
            ProductAttributeFilter::query()->delete();

            $this->artisan('filters:generate', [
                'category_id' => $this->category->id,
                '--mode' => $mode,
                '--force' => true
            ])
            ->assertExitCode(0);

            // Проверяем, что фильтр создался (кроме aggregated, который может не создать для одной категории)
            $this->assertDatabaseHas('product_attribute_filters', [
                'category_id' => $this->category->id,
                'attribute_id' => $this->attribute->id
            ]);
        }
    }

    public function test_command_processes_all_categories_when_no_id_provided()
    {
        $category2 = Category::factory()->create(['name' => 'Вторая категория']);
        $product3 = Product::factory()->create(['name' => 'Продукт 3']);
        
        ProductCategory::factory()->create([
            'product_id' => $product3->id,
            'category_id' => $category2->id
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $product3->id,
            'unit' => 'Вт',
            'value_from' => '300',
            'value_to' => null,
            'value' => '300 Вт'
        ]);

        // Добавим еще один продукт во вторую категорию чтобы у неё было достаточно данных для фильтра
        $product4 = Product::factory()->create(['name' => 'Продукт 4']);
        ProductCategory::factory()->create([
            'product_id' => $product4->id,
            'category_id' => $category2->id
        ]);
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $product4->id,
            'unit' => 'Вт',
            'value_from' => '400',
            'value_to' => null,
            'value' => '400 Вт'
        ]);

        $this->artisan('filters:generate', ['--mode' => 'direct'])
            ->expectsOutput('🚀 Универсальная генерация фильтров')
            ->expectsOutputToContain('Найдено категорий: 2')
            ->assertExitCode(0);

        // Проверяем, что фильтры созданы для обеих категорий
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id
        ]);

        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $category2->id,
            'attribute_id' => $this->attribute->id
        ]);
    }

    public function test_command_handles_range_type_correctly()
    {
        // Обновляем данные для поддержки range типа
        ProductAttributeValue::where('product_id', $this->product1->id)->update([
            'value_from' => '100',
            'value_to' => '150'
        ]);
        ProductAttributeValue::where('product_id', $this->product2->id)->update([
            'value_from' => '200',
            'value_to' => '250'
        ]);

        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--mode' => 'direct'
        ])
        ->assertExitCode(0);

        // Проверяем, что создался range фильтр
        $filter = ProductAttributeFilter::where('category_id', $this->category->id)->first();
        $this->assertEquals('range', $filter->type);
        $this->assertArrayHasKey('min', $filter->options);
        $this->assertArrayHasKey('max', $filter->options);
    }

    public function test_command_shows_statistics()
    {
        $this->artisan('filters:generate', ['category_id' => $this->category->id])
            ->expectsOutputToContain('📈 Результаты обработки')
            ->expectsOutputToContain('Обработано категорий')
            ->expectsOutputToContain('Создано фильтров')
            ->assertExitCode(0);
    }

    public function test_command_respects_min_coverage_option()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--mode' => 'direct',
            '--min-coverage' => 100, // 100% покрытие
        ])
        ->assertExitCode(0);

        // При 100% покрытии должен создаться фильтр
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->attribute->id
        ]);
    }
}
