<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RemoveFromCompareRequest extends FormRequest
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
            'product_id' => 'required|integer|exists:products,id',
        ];
    }

    /**
     * Получить пользовательские сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'ID товара обязателен',
            'product_id.integer' => 'ID товара должен быть числом',
            'product_id.exists' => 'Товар с указанным ID не найден',
        ];
    }
}
