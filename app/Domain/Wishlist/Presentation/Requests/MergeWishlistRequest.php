<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MergeWishlistRequest extends FormRequest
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
            'guest_products' => 'array|max:100',
            'guest_products.*' => 'integer',
        ];
    }

    /**
     * Получить сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'guest_products.array' => 'Список товаров должен быть массивом',
            'guest_products.max' => 'Максимальное количество товаров для объединения: 100',
            'guest_products.*.integer' => 'ID товара должен быть числом',
        ];
    }
}
