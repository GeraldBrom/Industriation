<?php

declare(strict_types=1);

namespace App\Domain\Auth\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'regex:/^(\+7|7|8)?[0-9]{10}$/',
            ],
            'session_id' => [
                'required',
                'string',
                'min:10',
                'max:64',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Номер телефона обязателен',
            'phone.regex' => 'Введите корректный российский номер телефона',
            'session_id.required' => 'Идентификатор сессии обязателен',
            'session_id.min' => 'Некорректный идентификатор сессии',
            'session_id.max' => 'Некорректный идентификатор сессии',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'номер телефона',
            'session_id' => 'идентификатор сессии',
        ];
    }
}
