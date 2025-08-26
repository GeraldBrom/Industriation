<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryCreateRequest extends FormRequest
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
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'main_image' => 'nullable|string|max:255',
            'sort_order' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'parent_id' => 'nullable|integer|exists:categories,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Название категории обязательно',
            'name.unique' => 'Категория с таким названием уже существует',
            'name.max' => 'Название категории не может быть длиннее 255 символов',
            'parent_id.exists' => 'Указанная родительская категория не найдена',
            'sort_order.min' => 'Порядок сортировки не может быть отрицательным',
            'meta_title.max' => 'Meta title не может быть длиннее 255 символов',
            'main_image.max' => 'Путь к изображению не может быть длиннее 255 символов',
        ];
    }
}
