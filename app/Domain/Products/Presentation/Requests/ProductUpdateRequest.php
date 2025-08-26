<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductUpdateRequest extends FormRequest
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
        $productId = $this->route('product');
        
        return [
            'sku' => [
                'sometimes', 
                'string', 
                'max:255', 
                Rule::unique('products', 'sku')->ignore($productId)
            ],
            'sku_org' => ['sometimes', 'string', 'max:255'],
            'upc' => ['sometimes', 'string', 'max:100'],
            'vat_rate' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'main_image' => ['sometimes', 'string', 'max:255'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'quantity_remote' => ['sometimes', 'integer', 'min:0'],
            'quantity_days' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'views_count' => ['sometimes', 'integer', 'min:0'],
            'sales_count' => ['sometimes', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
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
            'sku.unique' => 'Товар с таким SKU уже существует',
            'price.numeric' => 'Цена должна быть числом',
            'price.min' => 'Цена не может быть отрицательной',
            'category_id.exists' => 'Выбранная категория не существует',
        ];
    }
} 