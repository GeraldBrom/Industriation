<?php

declare(strict_types=1);

namespace App\Domain\Categories\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Можно добавить проверку прав доступа
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $categoryId = $this->route('category') ?? $this->route('id');
        
        return [
            'name' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($categoryId),
            ],
            'description' => 'nullable|string|max:1000',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'main_image' => 'nullable|string|max:255|url',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
            'parent_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                Rule::notIn([$categoryId]), // Нельзя сделать категорию родителем самой себя
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'Название категории не может быть длиннее 255 символов',
            'name.unique' => 'Категория с таким названием уже существует',
            'description.max' => 'Описание не может быть длиннее 1000 символов',
            'meta_title.max' => 'SEO заголовок не может быть длиннее 255 символов',
            'meta_description.max' => 'SEO описание не может быть длиннее 500 символов',
            'meta_keywords.max' => 'SEO ключевые слова не могут быть длиннее 500 символов',
            'main_image.url' => 'Главное изображение должно быть валидным URL',
            'sort_order.integer' => 'Порядок сортировки должен быть числом',
            'sort_order.min' => 'Порядок сортировки не может быть меньше 0',
            'sort_order.max' => 'Порядок сортировки не может быть больше 999',
            'is_active.boolean' => 'Статус активности должен быть true или false',
            'parent_id.integer' => 'ID родительской категории должен быть числом',
            'parent_id.exists' => 'Родительская категория не найдена',
            'parent_id.not_in' => 'Категория не может быть родителем самой себя',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'название категории',
            'description' => 'описание',
            'meta_title' => 'SEO заголовок',
            'meta_description' => 'SEO описание',
            'meta_keywords' => 'SEO ключевые слова',
            'main_image' => 'главное изображение',
            'sort_order' => 'порядок сортировки',
            'is_active' => 'статус активности',
            'parent_id' => 'родительская категория',
        ];
    }
}

