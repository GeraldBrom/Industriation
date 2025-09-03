<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductCompareRequest extends FormRequest
{
    /**
     * Определить, авторизован ли пользователь для выполнения этого запроса
     */
    public function authorize(): bool
    {
        // Сравнение товаров доступно всем пользователям
        return true;
    }

    /**
     * Получить правила валидации для запроса
     */
    public function rules(): array
    {
        return [
            'product_ids' => 'required|array|min:2|max:10',
            'product_ids.*' => 'required|integer|exists:products,id',
        ];
    }

    /**
     * Получить пользовательские сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'product_ids.required' => 'Необходимо указать ID товаров для сравнения',
            'product_ids.array' => 'ID товаров должны быть переданы в виде массива',
            'product_ids.min' => 'Для сравнения необходимо минимум 2 товара',
            'product_ids.max' => 'Можно сравнивать максимум 10 товаров одновременно',
            'product_ids.*.required' => 'ID товара обязателен',
            'product_ids.*.integer' => 'ID товара должен быть числом',
            'product_ids.*.exists' => 'Товар с указанным ID не найден',
        ];
    }

    /**
     * Получить массив ID товаров для сравнения
     */
    public function getProductIds(): array
    {
        return $this->input('product_ids', []);
    }
}
