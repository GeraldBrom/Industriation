<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RemoveFromWishlistRequest extends FormRequest
{
    /**
     * Определить, может ли пользователь делать этот запрос
     */
    public function authorize(): bool
    {
        return true; // Авторизация проверяется в middleware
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
     * Получить сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'ID товара обязателен для заполнения',
            'product_id.integer' => 'ID товара должен быть числом',
            'product_id.exists' => 'Товар с указанным ID не найден',
        ];
    }
}
