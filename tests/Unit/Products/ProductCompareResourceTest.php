<?php

declare(strict_types=1);

namespace Tests\Unit\Products;

use App\Domain\Products\Presentation\Resources\ProductCompareResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductCompareResourceTest extends TestCase
{
    /**
     * Тест преобразования данных с одной категорией
     */
    public function test_to_array_single_category(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Тестовая категория',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Тестовый товар 1',
                            'sku' => 'TEST001',
                            'price' => 1000.50,
                            'main_image' => '/images/test1.jpg',
                            'quantity' => 10,
                            'manufacturer' => [
                                'id' => 1,
                                'name' => 'Test Manufacturer'
                            ],
                            'attribute_groups' => [
                                [
                                    'id' => 1,
                                    'name' => 'Основные характеристики',
                                    'order_index' => 1,
                                    'attributes' => [
                                        [
                                            'id' => 1,
                                            'name' => 'Мощность',
                                            'display_name' => 'Мощность',
                                            'type' => 'number',
                                            'unit' => 'Вт',
                                            'value' => '100',
                                            'value_from' => null,
                                            'value_to' => null
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertCount(1, $result['categories']);

        $category = $result['categories'][0];
        $this->assertEquals(1, $category['id']);
        $this->assertEquals('Тестовая категория', $category['name']);
        $this->assertArrayHasKey('products', $category);
        $this->assertCount(1, $category['products']);

        $product = $category['products'][0];
        $this->assertEquals(1, $product['id']);
        $this->assertEquals('Тестовый товар 1', $product['name']);
        $this->assertEquals('TEST001', $product['sku']);
        $this->assertEquals(1000.50, $product['price']);
        $this->assertArrayHasKey('manufacturer', $product);
        $this->assertArrayHasKey('attribute_groups', $product);
    }

    /**
     * Тест преобразования данных с несколькими категориями
     */
    public function test_to_array_multiple_categories(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Категория 1',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Товар 1',
                            'sku' => 'TEST001',
                            'price' => 1000,
                            'main_image' => null,
                            'quantity' => 5,
                            'manufacturer' => null,
                            'attribute_groups' => []
                        ]
                    ]
                ],
                [
                    'id' => 2,
                    'name' => 'Категория 2',
                    'products' => [
                        [
                            'id' => 2,
                            'name' => 'Товар 2',
                            'sku' => 'TEST002',
                            'price' => 2000,
                            'main_image' => '/images/test2.jpg',
                            'quantity' => 3,
                            'manufacturer' => [
                                'id' => 2,
                                'name' => 'Manufacturer 2'
                            ],
                            'attribute_groups' => []
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertCount(2, $result['categories']);

        // Проверяем первую категорию
        $category1 = $result['categories'][0];
        $this->assertEquals(1, $category1['id']);
        $this->assertEquals('Категория 1', $category1['name']);
        $this->assertCount(1, $category1['products']);

        // Проверяем вторую категорию
        $category2 = $result['categories'][1];
        $this->assertEquals(2, $category2['id']);
        $this->assertEquals('Категория 2', $category2['name']);
        $this->assertCount(1, $category2['products']);
    }

    /**
     * Тест с пустыми категориями
     */
    public function test_to_array_empty_categories(): void
    {
        $testData = [
            'categories' => []
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertEmpty($result['categories']);
    }

    /**
     * Тест структуры атрибутов
     */
    public function test_attributes_structure(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Тестовая категория',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Тестовый товар',
                            'sku' => 'TEST001',
                            'price' => 1000,
                            'main_image' => null,
                            'quantity' => 10,
                            'manufacturer' => null,
                            'attribute_groups' => [
                                [
                                    'id' => 1,
                                    'name' => 'Группа 1',
                                    'order_index' => 1,
                                    'attributes' => [
                                        [
                                            'id' => 1,
                                            'name' => 'Атрибут 1',
                                            'display_name' => 'Отображаемое имя',
                                            'type' => 'string',
                                            'unit' => null,
                                            'value' => 'Значение',
                                            'value_from' => null,
                                            'value_to' => null
                                        ],
                                        [
                                            'id' => 2,
                                            'name' => 'Атрибут 2',
                                            'display_name' => 'Диапазон',
                                            'type' => 'range',
                                            'unit' => '°C',
                                            'value' => null,
                                            'value_from' => '-10',
                                            'value_to' => '60'
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $product = $result['categories'][0]['products'][0];
        $attributeGroup = $product['attribute_groups'][0];
        
        $this->assertEquals(1, $attributeGroup['id']);
        $this->assertEquals('Группа 1', $attributeGroup['name']);
        $this->assertEquals(1, $attributeGroup['order_index']);
        $this->assertCount(2, $attributeGroup['attributes']);

        // Проверяем первый атрибут
        $attribute1 = $attributeGroup['attributes'][0];
        $this->assertEquals(1, $attribute1['id']);
        $this->assertEquals('Атрибут 1', $attribute1['name']);
        $this->assertEquals('Отображаемое имя', $attribute1['display_name']);
        $this->assertEquals('string', $attribute1['type']);
        $this->assertNull($attribute1['unit']);
        $this->assertEquals('Значение', $attribute1['value']);
        $this->assertNull($attribute1['value_from']);
        $this->assertNull($attribute1['value_to']);

        // Проверяем второй атрибут (диапазон)
        $attribute2 = $attributeGroup['attributes'][1];
        $this->assertEquals(2, $attribute2['id']);
        $this->assertEquals('range', $attribute2['type']);
        $this->assertEquals('°C', $attribute2['unit']);
        $this->assertNull($attribute2['value']);
        $this->assertEquals('-10', $attribute2['value_from']);
        $this->assertEquals('60', $attribute2['value_to']);
    }

    /**
     * Тест с товарами без атрибутов
     */
    public function test_products_without_attributes(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Категория без атрибутов',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Товар без атрибутов',
                            'sku' => 'TEST001',
                            'price' => 1000,
                            'main_image' => null,
                            'quantity' => 10,
                            'manufacturer' => [
                                'id' => 1,
                                'name' => 'Test Manufacturer'
                            ],
                            'attribute_groups' => []
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $product = $result['categories'][0]['products'][0];
        $this->assertArrayHasKey('attribute_groups', $product);
        $this->assertEmpty($product['attribute_groups']);
    }

    /**
     * Тест с товарами без производителя
     */
    public function test_products_without_manufacturer(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Категория',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Товар без производителя',
                            'sku' => 'TEST001',
                            'price' => 1000,
                            'main_image' => null,
                            'quantity' => 10,
                            'manufacturer' => null,
                            'attribute_groups' => []
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $product = $result['categories'][0]['products'][0];
        $this->assertArrayHasKey('manufacturer', $product);
        $this->assertNull($product['manufacturer']);
    }

    /**
     * Тест корректности типов данных
     */
    public function test_data_types(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Тестовая категория',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Тестовый товар',
                            'sku' => 'TEST001',
                            'price' => 1000.50,
                            'main_image' => '/images/test.jpg',
                            'quantity' => 10,
                            'manufacturer' => [
                                'id' => 1,
                                'name' => 'Test Manufacturer'
                            ],
                            'attribute_groups' => []
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();
        
        $result = $resource->toArray($request);

        $category = $result['categories'][0];
        $product = $category['products'][0];

        // Проверяем типы данных
        $this->assertIsInt($category['id']);
        $this->assertIsString($category['name']);
        $this->assertIsArray($category['products']); // Laravel Collection преобразуется в массив

        $this->assertIsInt($product['id']);
        $this->assertIsString($product['name']);
        $this->assertIsString($product['sku']);
        $this->assertIsFloat($product['price']);
        $this->assertIsString($product['main_image']);
        $this->assertIsInt($product['quantity']);
        $this->assertIsArray($product['manufacturer']);
        $this->assertIsArray($product['attribute_groups']);

        $this->assertIsInt($product['manufacturer']['id']);
        $this->assertIsString($product['manufacturer']['name']);
    }

    /**
     * Тест преобразования вложенных структур в массивы
     */
    public function test_nested_array_conversion(): void
    {
        $testData = [
            'categories' => [
                [
                    'id' => 1,
                    'name' => 'Тестовая категория',
                    'products' => [
                        [
                            'id' => 1,
                            'name' => 'Тестовый товар',
                            'sku' => 'TEST001',
                            'price' => 1000,
                            'main_image' => null,
                            'quantity' => 10,
                            'manufacturer' => null,
                            'attribute_groups' => [
                                [
                                    'id' => 1,
                                    'name' => 'Группа атрибутов',
                                    'order_index' => 1,
                                    'attributes' => [
                                        [
                                            'id' => 1,
                                            'name' => 'Атрибут',
                                            'display_name' => 'Атрибут',
                                            'type' => 'string',
                                            'unit' => null,
                                            'value' => 'Значение',
                                            'value_from' => null,
                                            'value_to' => null
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $resource = new ProductCompareResource($testData);
        $request = new Request();

        $result = $resource->toArray($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertIsArray($result['categories']);
        $this->assertCount(1, $result['categories']);

        $category = $result['categories'][0];
        $this->assertIsArray($category['products']);
        $this->assertCount(1, $category['products']);

        $product = $category['products'][0];
        $this->assertIsArray($product['attribute_groups']);
        $this->assertCount(1, $product['attribute_groups']);

        $group = $product['attribute_groups'][0];
        $this->assertIsArray($group['attributes']);
        $this->assertCount(1, $group['attributes']);
    }
}

