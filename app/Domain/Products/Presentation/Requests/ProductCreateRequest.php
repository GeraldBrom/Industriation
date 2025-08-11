<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Авторизация через middleware
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['required', 'integer', 'min:1'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['string', 'url'],
            'attributes' => ['nullable', 'array'],
            'specifications' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Название товара обязательно для заполнения',
            'name.min' => 'Название товара не может быть пустым',
            'name.max' => 'Название товара не может быть длиннее 255 символов',
            'price.required' => 'Цена товара обязательна для заполнения',
            'price.numeric' => 'Цена товара должна быть числом',
            'price.min' => 'Цена товара не может быть отрицательной',
            'sale_price.numeric' => 'Цена со скидкой должна быть числом',
            'sale_price.min' => 'Цена со скидкой не может быть отрицательной',
            'category_id.required' => 'Категория товара обязательна для заполнения',
            'category_id.integer' => 'Категория товара должна быть числом',
            'category_id.min' => 'Некорректная категория товара',
            'sku.required' => 'SKU товара обязателен для заполнения',
            'sku.string' => 'SKU товара должен быть строкой',
            'sku.max' => 'SKU товара не может быть длиннее 100 символов',
            'sku.unique' => 'Товар с таким SKU уже существует',
            'stock_quantity.integer' => 'Количество товара должно быть целым числом',
            'stock_quantity.min' => 'Количество товара не может быть отрицательным',
            'is_active.boolean' => 'Статус активности должен быть логическим значением',
            'is_featured.boolean' => 'Статус рекомендуемого товара должен быть логическим значением',
            'images.array' => 'Изображения должны быть массивом',
            'images.*.url' => 'Каждое изображение должно быть корректным URL',
            'attributes.array' => 'Атрибуты должны быть массивом',
            'specifications.array' => 'Спецификации должны быть массивом',
        ];
    }
} 