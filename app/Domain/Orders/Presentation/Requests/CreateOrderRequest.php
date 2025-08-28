<?php

namespace App\Domain\Orders\Presentation\Requests;

use App\Domain\Orders\Domain\Enums\DeliveryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cart_id' => ['required', 'exists:carts,id'],
            
            // Данные клиента
            'customer_inn' => ['nullable', 'string', 'regex:/^\d{10}$|^\d{12}$/'],
            'customer_kpp' => ['nullable', 'string', 'regex:/^\d{9}$/'],
            'customer_first_name' => ['required', 'string', 'max:255'],
            'customer_last_name' => ['required', 'string', 'max:255'],
            'customer_phone' => [
                'required', 
                'string', 
                'regex:/^[78]\d{10}$/' // Российские номера: 7XXXXXXXXXX или 8XXXXXXXXXX (11 цифр)
            ],
            'customer_email' => ['required', 'email', 'max:255'],
            
            // Доставка
            'delivery_type' => [
                'required',
                Rule::enum(DeliveryType::class)
            ],
            'delivery_city' => [
                'nullable',
                'string',
                'max:255',
                'required_if:delivery_type,terminal'
            ],
            'delivery_address' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:delivery_type,terminal'
            ],
            
            // Дополнительная информация
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cart_id.required' => 'Корзина обязательна для создания заказа',
            'cart_id.exists' => 'Указанная корзина не найдена',
            
            'customer_inn.regex' => 'ИНН должен содержать 10 или 12 цифр',
            'customer_kpp.regex' => 'КПП должен содержать 9 цифр',
            'customer_first_name.required' => 'Имя обязательно для заполнения',
            'customer_last_name.required' => 'Фамилия обязательна для заполнения',
            'customer_phone.required' => 'Телефон обязателен для заполнения',
            'customer_phone.regex' => 'Телефон должен быть в формате 7XXXXXXXXXX или 8XXXXXXXXXX (11 цифр)',
            'customer_email.required' => 'Email обязателен для заполнения',
            'customer_email.email' => 'Неверный формат email',
            
            'delivery_type.required' => 'Тип доставки обязателен',
            'delivery_city.required_if' => 'Город обязателен для доставки до терминала',
            'delivery_address.required_if' => 'Адрес обязателен для доставки до терминала',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_inn' => 'ИНН',
            'customer_kpp' => 'КПП',
            'customer_first_name' => 'Имя',
            'customer_last_name' => 'Фамилия',
            'customer_phone' => 'Телефон',
            'customer_email' => 'Email',
            'delivery_type' => 'Тип доставки',
            'delivery_city' => 'Город доставки',
            'delivery_address' => 'Адрес доставки',
            'notes' => 'Примечания',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Очистка телефона от лишних символов и нормализация
        if ($this->has('customer_phone')) {
            $phone = preg_replace('/[^\d]/', '', $this->customer_phone);
            
            // Нормализация российских номеров
            if (strlen($phone) === 11 && $phone[0] === '8') {
                $phone = '7' . substr($phone, 1); // 8XXXXXXXXXX -> 7XXXXXXXXXX
            }
            
            $this->merge(['customer_phone' => $phone]);
        }

        // Очистка ИНН и КПП от лишних символов
        if ($this->has('customer_inn')) {
            $inn = preg_replace('/\D/', '', $this->customer_inn);
            $this->merge(['customer_inn' => $inn ?: null]);
        }

        if ($this->has('customer_kpp')) {
            $kpp = preg_replace('/\D/', '', $this->customer_kpp);
            $this->merge(['customer_kpp' => $kpp ?: null]);
        }
    }
}