<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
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
            'query' => 'required|string|min:2|max:255',
            'category_id' => 'sometimes|integer|exists:categories,id',
            'filters' => 'sometimes|array',
            'filters.*' => 'sometimes|string|max:255',
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'sort_by' => 'sometimes|string|in:relevance,name,price,created_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'query.required' => 'Поисковый запрос обязателен',
            'query.min' => 'Поисковый запрос должен содержать минимум 2 символа',
            'query.max' => 'Поисковый запрос не может быть длиннее 255 символов',
            'category_id.exists' => 'Указанная категория не найдена',
            'per_page.max' => 'Максимальное количество элементов на странице: 100',
            'sort_by.in' => 'Недопустимое поле для сортировки',
            'sort_order.in' => 'Порядок сортировки должен быть asc или desc',
        ];
    }
}
