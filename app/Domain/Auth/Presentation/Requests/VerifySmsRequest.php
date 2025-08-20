<?php

declare(strict_types=1);

namespace App\Domain\Auth\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifySmsRequest extends FormRequest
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
            'code' => [
                'required',
                'string',
                'regex:/^[0-9]{' . config('services.ssms_su.code_length', 6) . '}$/',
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
            'code.required' => 'Код подтверждения обязателен',
            'code.regex' => 'Код должен состоять из ' . config('services.ssms_su.code_length', 6) . ' цифр',
            'session_id.required' => 'Идентификатор сессии обязателен',
            'session_id.min' => 'Некорректный идентификатор сессии',
            'session_id.max' => 'Некорректный идентификатор сессии',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'номер телефона',
            'code' => 'код подтверждения',
            'session_id' => 'идентификатор сессии',
        ];
    }
}
