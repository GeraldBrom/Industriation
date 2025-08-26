<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'filters' => 'sometimes|array',
            'filters.*' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|integer|exists:categories,id',
            'sort_by' => 'sometimes|string|in:name,price,created_at,popularity',
            'sort_order' => 'sometimes|string|in:asc,desc',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'price_min' => 'sometimes|numeric|min:0',
            'price_max' => 'sometimes|numeric|min:0',
            'manufacturer_id' => 'sometimes|integer|exists:manufacturers,id',
            'in_stock' => 'sometimes|boolean',
            'is_featured' => 'sometimes|boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Указанная категория не найдена',
            'manufacturer_id.exists' => 'Указанный производитель не найден',
            'sort_by.in' => 'Недопустимое поле для сортировки',
            'sort_order.in' => 'Порядок сортировки должен быть asc или desc',
            'per_page.max' => 'Максимальное количество элементов на странице: 100',
            'price_min.min' => 'Минимальная цена не может быть отрицательной',
            'price_max.min' => 'Максимальная цена не может быть отрицательной',
        ];
    }
}
