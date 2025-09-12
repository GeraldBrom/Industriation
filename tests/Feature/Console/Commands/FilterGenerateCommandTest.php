<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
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

    public function test_command_validates_consistency_with_no_issues()
    {
        // Создаем правильно настроенную группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);

        $attributeWithGroup = ProductAttribute::factory()->create([
            'name' => 'Атрибут с группой',
            'group_id' => $group->id
        ]);

        // Создаем правильно настроенный фильтр
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $attributeWithGroup->id,
            'attribute_group_id' => $group->id,
            'name' => 'Правильный фильтр',
            'is_active' => true
        ]);

        $this->artisan('filters:generate --validate-consistency')
            ->expectsOutput('🔍 Проверка консистентности связей фильтров и групп...')
            ->expectsOutput('✅ Все связи консистентны!')
            ->assertExitCode(0);
    }

    public function test_command_validates_consistency_with_issues()
    {
        // Создаем группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);

        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут с группой',
            'group_id' => $group->id
        ]);

        // Создаем фильтр без группы (проблема missing_group_link)
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => null,
            'name' => 'Фильтр без группы',
            'is_active' => true
        ]);

        $this->artisan('filters:generate --validate-consistency')
            ->expectsOutput('🔍 Проверка консистентности связей фильтров и групп...')
            ->expectsOutputToContain('⚠️ Найдено проблем:')
            ->expectsOutputToContain('missing_group_link')
            ->expectsOutput('💡 Для исправления проблем используйте опцию --fix-consistency')
            ->assertExitCode(0);
    }

    public function test_command_fixes_consistency_issues()
    {
        // Создаем группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);

        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут с группой',
            'group_id' => $group->id
        ]);

        // Создаем проблемный фильтр
        $problematicFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => null, // Должна быть группа
            'name' => 'Проблемный фильтр',
            'is_active' => true
        ]);

        $this->artisan('filters:generate --fix-consistency')
            ->expectsOutput('🔧 Исправление проблем консистентности...')
            ->expectsOutputToContain('🔧 Исправление')
            ->expectsOutputToContain('✅ Исправлено проблем:')
            ->expectsOutputToContain('🔄 Обновлено связей:')
            ->assertExitCode(0);

        // Проверяем, что проблема исправлена
        $problematicFilter->refresh();
        $this->assertEquals($group->id, $problematicFilter->attribute_group_id);
    }

    public function test_command_fixes_consistency_when_no_issues()
    {
        // Создаем правильно настроенную группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);

        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут с группой',
            'group_id' => $group->id
        ]);

        // Создаем правильно настроенный фильтр
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Правильный фильтр',
            'is_active' => true
        ]);

        $this->artisan('filters:generate --fix-consistency')
            ->expectsOutput('🔧 Исправление проблем консистентности...')
            ->expectsOutput('✅ Все связи уже консистентны!')
            ->assertExitCode(0);
    }

    public function test_command_syncs_groups_after_generation()
    {
        // Создаем группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Синхронизируемая группа',
            'category_id' => $this->category->id
        ]);

        $attributeWithGroup = ProductAttribute::factory()->create([
            'name' => 'Синхронизируемый атрибут',
            'group_id' => $group->id
        ]);

        // Обновляем тестовые данные для использования нового атрибута
        ProductAttributeValue::query()->delete();
        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithGroup->id,
            'product_id' => $this->product1->id,
            'unit' => 'Вт',
            'value_from' => '100',
            'value_to' => null,
            'value' => '100 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithGroup->id,
            'product_id' => $this->product2->id,
            'unit' => 'Вт',  
            'value_from' => '200',
            'value_to' => null,
            'value' => '200 Вт'
        ]);

        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--sync-groups' => true,
            '--force' => 1
        ])
        ->expectsOutput('🚀 Универсальная генерация фильтров')
        ->expectsOutputToContain('🔗 Синхронизация фильтров с группами атрибутов...')
        ->expectsOutputToContain('✅ Синхронизировано фильтров:')
        ->assertExitCode(0);

        // Проверяем, что фильтр создался с правильной группой
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->category->id,
            'attribute_id' => $attributeWithGroup->id,
            'attribute_group_id' => $group->id,
            'is_active' => true
        ]);
    }

    public function test_command_shows_sync_groups_option_in_parameters()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--sync-groups' => true
        ])
        ->expectsOutputToContain('🔗 Синхронизация групп: Да')
        ->assertExitCode(0);
    }

    public function test_command_shows_validate_consistency_option_in_parameters()
    {
        $this->artisan('filters:generate --validate-consistency')
            ->expectsOutputToContain('🔍 Проверка консистентности: Да')
            ->assertExitCode(0);
    }

    public function test_command_shows_fix_consistency_option_in_parameters()
    {
        $this->artisan('filters:generate --fix-consistency')
            ->expectsOutputToContain('🔧 Исправление консистентности: Да')
            ->assertExitCode(0);
    }

    public function test_command_syncs_groups_for_all_categories()
    {
        // Создаем вторую категорию
        $category2 = Category::factory()->create(['name' => 'Вторая категория']);
        $product3 = Product::factory()->create(['name' => 'Продукт 3']);
        
        ProductCategory::factory()->create([
            'product_id' => $product3->id,
            'category_id' => $category2->id
        ]);

        // Создаем группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Общая группа'
        ]);

        $attribute = ProductAttribute::factory()->create([
            'name' => 'Общий атрибут',
            'group_id' => $group->id
        ]);

        // Добавляем значения для новой категории
        ProductAttributeValue::factory()->create([
            'attribute_id' => $attribute->id,
            'product_id' => $product3->id,
            'unit' => 'кг',
            'value_from' => '1',
            'value_to' => null,
            'value' => '1 кг'
        ]);

        $this->artisan('filters:generate', [
            '--sync-groups' => true,
            '--mode' => 'direct'
        ])
        ->expectsOutputToContain('🔗 Синхронизация фильтров с группами атрибутов...')
        ->assertExitCode(0);
    }

    public function test_command_dry_run_skips_sync_groups()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--dry-run' => true,
            '--sync-groups' => true
        ])
        ->expectsOutputToContain('🔍 Режим предварительного просмотра - изменения не сохранены')
        ->assertExitCode(0);

        // В dry-run режиме синхронизация не должна запускаться
        // Проверить это можно, убедившись что в выводе нет сообщения о синхронизации
    }

    public function test_command_respects_all_new_options_together()
    {
        $this->artisan('filters:generate', [
            'category_id' => $this->category->id,
            '--sync-groups' => true,
            '--mode' => 'direct',
            '--min-coverage' => 50
        ])
        ->expectsOutputToContain('🔗 Синхронизация групп: Да')
        ->expectsOutputToContain('🔍 Проверка консистентности: Нет')
        ->expectsOutputToContain('🔧 Исправление консистентности: Нет')
        ->assertExitCode(0);
    }
}
