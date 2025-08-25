<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryUpdateRequest extends FormRequest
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
        $categoryId = $this->route('id');
        
        return [
            'name' => 'sometimes|string|max:255|unique:categories,name,' . $categoryId,
            'description' => 'sometimes|string|nullable',
            'meta_title' => 'sometimes|string|max:255|nullable',
            'meta_description' => 'sometimes|string|nullable',
            'meta_keywords' => 'sometimes|string|nullable',
            'main_image' => 'sometimes|string|max:255|nullable',
            'sort_order' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'parent_id' => 'sometimes|integer|exists:categories,id|nullable'
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Категория с таким названием уже существует',
            'name.max' => 'Название категории не может быть длиннее 255 символов',
            'parent_id.exists' => 'Указанная родительская категория не найдена',
            'sort_order.min' => 'Порядок сортировки не может быть отрицательным',
            'meta_title.max' => 'Meta title не может быть длиннее 255 символов',
            'main_image.max' => 'Путь к изображению не может быть длиннее 255 символов'
        ];
    }
}
