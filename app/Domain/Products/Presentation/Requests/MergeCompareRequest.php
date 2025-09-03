<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MergeCompareRequest extends FormRequest
{
    /**
     * Определить, авторизован ли пользователь для выполнения этого запроса
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Получить правила валидации для запроса
     */
    public function rules(): array
    {
        return [
            'guest_products' => 'sometimes|array|max:50',
            'guest_products.*' => 'integer|exists:products,id',
        ];
    }

    /**
     * Получить пользовательские сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'guest_products.array' => 'Товары должны быть переданы в виде массива',
            'guest_products.max' => 'Можно передать максимум 50 товаров',
            'guest_products.*.integer' => 'ID товара должен быть числом',
            'guest_products.*.exists' => 'Товар с указанным ID не найден',
        ];
    }
}
