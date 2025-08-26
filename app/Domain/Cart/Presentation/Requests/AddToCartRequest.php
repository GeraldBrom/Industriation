<?php

namespace App\Domain\Cart\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1|max:999',
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'ID товара обязательно для заполнения',
            'product_id.integer' => 'ID товара должно быть числом',
            'product_id.exists' => 'Товар с указанным ID не найден',
            'quantity.required' => 'Количество товара обязательно для заполнения',
            'quantity.integer' => 'Количество товара должно быть числом',
            'quantity.min' => 'Количество товара не может быть меньше 1',
            'quantity.max' => 'Количество товара не может быть больше 999',
        ];
    }
}
