<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Проверяем, что пользователь аутентифицирован и имеет права персонала
        if (!$this->user()) {
            return false;
        }

        return $this->user()->isStaff();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku'],
            'sku_org' => ['required', 'string', 'max:255'],
            'upc' => ['sometimes', 'string', 'max:100'],
            'vat_rate' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'main_image' => ['sometimes', 'string', 'max:255'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'quantity_remote' => ['sometimes', 'integer', 'min:0'],
            'quantity_days' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'views_count' => ['sometimes', 'integer', 'min:0'],
            'sales_count' => ['sometimes', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'manufacturer_id' => ['sometimes', 'integer', 'exists:manufacturers,id'],
            'series_id' => ['sometimes', 'integer', 'exists:series,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'sku.required' => 'SKU обязателен для заполнения',
            'sku.unique' => 'Товар с таким SKU уже существует',
            'sku_org.required' => 'SKU поставщика обязателен для заполнения',
            'price.required' => 'Цена обязательна для заполнения',
            'price.numeric' => 'Цена должна быть числом',
            'price.min' => 'Цена не может быть отрицательной',
            'category_id.required' => 'Категория обязательна для выбора',
            'category_id.exists' => 'Выбранная категория не существует',
        ];
    }
} 