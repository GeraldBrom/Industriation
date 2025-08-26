<?php

namespace App\Domain\Cart\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => 'required|integer|min:0|max:999',
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Количество товара обязательно для заполнения',
            'quantity.integer' => 'Количество товара должно быть числом',
            'quantity.min' => 'Количество товара не может быть отрицательным',
            'quantity.max' => 'Количество товара не может быть больше 999',
        ];
    }
}
