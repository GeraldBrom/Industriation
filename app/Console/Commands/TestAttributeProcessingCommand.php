<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessProductJob;
use App\Infrastructure\Queue\Jobs\RabbitMQ\ProcessProductsBatchJob;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;

class TestAttributeProcessingCommand extends Command
{
    protected $signature = 'test:attributes 
                           {--product-id=1 : ID продукта для тестирования}
                           {--batch : Тестировать пакетную обработку}
                           {--create-sample : Создать тестовые атрибуты}';

    protected $description = 'Тестирование обработки атрибутов товаров';

    public function handle()
    {
        $this->info('🧪 Начинаем тестирование обработки атрибутов...');

        if ($this->option('create-sample')) {
            $this->createSampleAttributes();
        }

        $productId = (int) $this->option('product-id');
        
        if ($this->option('batch')) {
            $this->testBatchProcessing($productId);
        } else {
            $this->testSingleProcessing($productId);
        }

        $this->info('✅ Тестирование завершено!');
        return 0;
    }

    protected function createSampleAttributes(): void
    {
        $this->info('📝 Создаем тестовые атрибуты...');

        $attributes = [
            [
                'name' => 'Напряжение',
                'type' => 'number',
                'input_type' => 'number',
                'is_filterable' => true,
                'is_active' => true,
                'is_range' => true
            ],
            [
                'name' => 'Материал',
                'type' => 'select',
                'input_type' => 'select',
                'is_filterable' => true,
                'is_active' => true,
                'options' => [
                    ['value' => 'steel', 'label' => 'Сталь'],
                    ['value' => 'aluminum', 'label' => 'Алюминий'],
                    ['value' => 'plastic', 'label' => 'Пластик']
                ]
            ],
            [
                'name' => 'Цвет',
                'type' => 'multiselect',
                'input_type' => 'checkbox',
                'is_filterable' => true,
                'is_active' => true,
                'options' => [
                    ['value' => 'red', 'label' => 'Красный'],
                    ['value' => 'blue', 'label' => 'Синий'],
                    ['value' => 'green', 'label' => 'Зеленый']
                ]
            ],
            [
                'name' => 'Водонепроницаемый',
                'type' => 'boolean',
                'input_type' => 'checkbox',
                'is_filterable' => true,
                'is_active' => true
            ]
        ];

        foreach ($attributes as $attributeData) {
            $existing = ProductAttribute::where('name', $attributeData['name'])->first();
            if (!$existing) {
                ProductAttribute::create($attributeData);
                $this->line("   ✓ Создан атрибут: {$attributeData['name']}");
            } else {
                $this->line("   - Атрибут уже существует: {$attributeData['name']}");
            }
        }
    }

    protected function testSingleProcessing(int $productId): void
    {
        $this->info("🔍 Тестируем обработку одного продукта (ID: {$productId})...");

        // Проверяем существование продукта
        $product = Product::find($productId);
        if (!$product) {
            $this->error("❌ Продукт с ID {$productId} не найден!");
            return;
        }

        $this->line("   📦 Продукт: {$product->name}");

        // Подготавливаем тестовые данные атрибутов
        $testData = $this->generateTestAttributeData();

        $this->info('📊 Тестовые данные атрибутов:');
        $this->line(json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Создаем и выполняем job
        $job = new ProcessProductJob(
            array_merge(['id' => $productId, 'name' => $product->name], ['attributes' => $testData]),
            'updated',
            false,
            false
        );

        try {
            $job->handle();
            $this->info('✅ Обработка завершена успешно!');

            // Проверяем результат
            $savedAttributes = ProductAttributeValue::getProductAttributes($productId, true);
            $this->info("💾 Сохранено атрибутов: " . count($savedAttributes));

            foreach ($savedAttributes as $savedAttribute) {
                $this->line("   • {$savedAttribute->attribute->name}: {$savedAttribute->getDisplayValue()}");
            }

        } catch (\Exception $e) {
            $this->error("❌ Ошибка при обработке: " . $e->getMessage());
        }
    }

    protected function testBatchProcessing(int $productId): void
    {
        $this->info("🔍 Тестируем пакетную обработку продуктов...");

        // Создаем тестовые данные для нескольких продуктов
        $products = [];
        for ($i = 0; $i < 3; $i++) {
            $currentId = $productId + $i;
            $product = Product::find($currentId);
            
            if (!$product) {
                $this->warn("⚠️  Продукт с ID {$currentId} не найден, пропускаем");
                continue;
            }

            $products[] = [
                'id' => $currentId,
                'name' => $product->name,
                'attributes' => $this->generateTestAttributeData()
            ];
        }

        if (empty($products)) {
            $this->error("❌ Нет доступных продуктов для тестирования!");
            return;
        }

        $this->info('📊 Тестируем пакет из ' . count($products) . ' продуктов');

        // Создаем и выполняем batch job
        $batchJob = new ProcessProductsBatchJob($products, 'attributes_created', false, false);

        try {
            $batchJob->handle();
            $this->info('✅ Пакетная обработка завершена успешно!');

            // Проверяем результаты
            foreach ($products as $productData) {
                $savedAttributes = ProductAttributeValue::getProductAttributes($productData['id'], true);
                $this->line("   📦 Продукт {$productData['id']}: сохранено " . count($savedAttributes) . " атрибутов");
            }

        } catch (\Exception $e) {
            $this->error("❌ Ошибка при пакетной обработке: " . $e->getMessage());
        }
    }

    protected function generateTestAttributeData(): array
    {
        // Получаем созданные атрибуты
        $voltageAttr = ProductAttribute::where('name', 'Напряжение')->first();
        $materialAttr = ProductAttribute::where('name', 'Материал')->first();
        $colorAttr = ProductAttribute::where('name', 'Цвет')->first();
        $waterproofAttr = ProductAttribute::where('name', 'Водонепроницаемый')->first();

        $testData = [];

        // Тест диапазонного атрибута
        if ($voltageAttr) {
            $testData[] = [
                'id' => $voltageAttr->id,
                'name' => 'Напряжение',
                'type' => 'number',
                'is_range' => true,
                'value' => ['from' => '220', 'to' => '240']
            ];
        }

        // Тест select атрибута
        if ($materialAttr) {
            $testData[] = [
                'id' => $materialAttr->id,
                'name' => 'Материал',
                'type' => 'select',
                'value' => 'aluminum'
            ];
        }

        // Тест multiselect атрибута
        if ($colorAttr) {
            $testData[] = [
                'id' => $colorAttr->id,
                'name' => 'Цвет',
                'type' => 'multiselect',
                'value' => ['red', 'blue']
            ];
        }

        // Тест boolean атрибута
        if ($waterproofAttr) {
            $testData[] = [
                'id' => $waterproofAttr->id,
                'name' => 'Водонепроницаемый',
                'type' => 'boolean',
                'value' => true
            ];
        }

        // Тест создания нового атрибута
        $testData[] = [
            'name' => 'Тестовый атрибут ' . time(),
            'type' => 'string',
            'input_type' => 'text',
            'is_active' => true,
            'value' => 'Тестовое значение'
        ];

        return $testData;
    }
}
