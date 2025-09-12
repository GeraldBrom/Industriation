<?php

declare(strict_types=1);

namespace Tests\Unit\Products;

use App\Domain\Products\Presentation\Requests\ProductCompareRequest;
use App\Models\Product;
use App\Models\Manufacturer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProductCompareRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовые товары
        $manufacturer = Manufacturer::factory()->create();
        Product::factory()->count(5)->create(['manufacturer_id' => $manufacturer->id]);
    }

    /**
     * Тест валидных данных
     */
    public function test_valid_data(): void
    {
        $products = Product::limit(3)->get();
        $productIds = $products->pluck('id')->toArray();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => $productIds],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    /**
     * Тест минимального количества товаров (2)
     */
    public function test_minimum_products_valid(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => $productIds],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    /**
     * Тест максимального количества товаров (10)
     */
    public function test_maximum_products_valid(): void
    {
        // Создаем дополнительные товары
        $manufacturer = Manufacturer::factory()->create();
        Product::factory()->count(5)->create(['manufacturer_id' => $manufacturer->id]);
        
        $products = Product::limit(10)->get();
        $productIds = $products->pluck('id')->toArray();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => $productIds],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    /**
     * Тест ошибки - слишком мало товаров
     */
    public function test_too_few_products(): void
    {
        $product = Product::first();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => [$product->id]],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids'));
        $this->assertStringContainsString('минимум 2', $validator->errors()->first('product_ids'));
    }

    /**
     * Тест ошибки - слишком много товаров
     */
    public function test_too_many_products(): void
    {
        $productIds = range(1, 11); // 11 товаров

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => $productIds],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids'));
        $this->assertStringContainsString('максимум 10', $validator->errors()->first('product_ids'));
    }

    /**
     * Тест ошибки - отсутствует поле product_ids
     */
    public function test_missing_product_ids(): void
    {
        $request = new ProductCompareRequest();
        $validator = Validator::make(
            [],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids'));
        $this->assertStringContainsString('Необходимо указать ID товаров для сравнения', $validator->errors()->first('product_ids'));
    }

    /**
     * Тест ошибки - неверный тип данных
     */
    public function test_invalid_data_type(): void
    {
        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => 'invalid'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids'));
    }

    /**
     * Тест ошибки - несуществующие товары
     */
    public function test_nonexistent_products(): void
    {
        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => [999999, 999998]],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids.0'));
        $this->assertTrue($validator->errors()->has('product_ids.1'));
    }

    /**
     * Тест ошибки - смешанные валидные и невалидные ID
     */
    public function test_mixed_valid_invalid_ids(): void
    {
        $validProduct = Product::first();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => [$validProduct->id, 999999]],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids.1'));
        $this->assertFalse($validator->errors()->has('product_ids.0'));
    }

    /**
     * Тест ошибки - дублирующиеся ID
     */
    public function test_duplicate_product_ids(): void
    {
        $product = Product::first();

        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => [$product->id, $product->id]],
            $request->rules(),
            $request->messages()
        );

        // Валидация должна пройти, так как правила не запрещают дубли
        // Но в реальном приложении можно добавить правило 'distinct'
        $this->assertTrue($validator->passes());
    }

    /**
     * Тест ошибки - нечисловые ID
     */
    public function test_non_numeric_ids(): void
    {
        $request = new ProductCompareRequest();
        $validator = Validator::make(
            ['product_ids' => ['abc', 'def']],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('product_ids.0'));
        $this->assertTrue($validator->errors()->has('product_ids.1'));
    }

    /**
     * Тест метода getProductIds()
     */
    public function test_get_product_ids_method(): void
    {
        $products = Product::limit(3)->get();
        $productIds = $products->pluck('id')->toArray();

        $request = new ProductCompareRequest();
        $request->merge(['product_ids' => $productIds]);

        $this->assertEquals($productIds, $request->getProductIds());
    }

    /**
     * Тест метода getProductIds() с пустыми данными
     */
    public function test_get_product_ids_empty(): void
    {
        $request = new ProductCompareRequest();

        $this->assertEquals([], $request->getProductIds());
    }

    /**
     * Тест авторизации - должна быть доступна всем
     */
    public function test_authorization(): void
    {
        $request = new ProductCompareRequest();

        $this->assertTrue($request->authorize());
    }

    /**
     * Тест пользовательских сообщений об ошибках
     */
    public function test_custom_error_messages(): void
    {
        $request = new ProductCompareRequest();
        $messages = $request->messages();

        $this->assertIsArray($messages);
        $this->assertArrayHasKey('product_ids.required', $messages);
        $this->assertArrayHasKey('product_ids.array', $messages);
        $this->assertArrayHasKey('product_ids.min', $messages);
        $this->assertArrayHasKey('product_ids.max', $messages);
        $this->assertArrayHasKey('product_ids.*.required', $messages);
        $this->assertArrayHasKey('product_ids.*.integer', $messages);
        $this->assertArrayHasKey('product_ids.*.exists', $messages);

        // Проверяем, что сообщения на русском языке
        $this->assertStringContainsString('товар', $messages['product_ids.required']);
        $this->assertStringContainsString('массив', $messages['product_ids.array']);
    }

    /**
     * Тест граничных значений
     */
    public function test_boundary_values(): void
    {
        $request = new ProductCompareRequest();

        // Тест с 1 товаром (граница минимума)
        $validator1 = Validator::make(
            ['product_ids' => [Product::first()->id]],
            $request->rules()
        );
        $this->assertTrue($validator1->fails());

        // Тест с 2 товарами (минимум)
        $products2 = Product::limit(2)->get();
        $validator2 = Validator::make(
            ['product_ids' => $products2->pluck('id')->toArray()],
            $request->rules()
        );
        $this->assertTrue($validator2->passes());

        // Создаем дополнительные товары для тестирования максимума
        $manufacturer = Manufacturer::factory()->create();
        Product::factory()->count(6)->create(['manufacturer_id' => $manufacturer->id]);

        // Тест с 10 товарами (максимум)
        $products10 = Product::limit(10)->get();
        $validator10 = Validator::make(
            ['product_ids' => $products10->pluck('id')->toArray()],
            $request->rules()
        );
        $this->assertTrue($validator10->passes());

        // Тест с 11 товарами (граница максимума)
        $products11 = Product::limit(11)->get();
        if ($products11->count() >= 11) {
            $validator11 = Validator::make(
                ['product_ids' => $products11->pluck('id')->toArray()],
                $request->rules()
            );
            $this->assertTrue($validator11->fails());
        }
    }
}

