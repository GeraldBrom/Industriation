<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Поле "Имя" обязательно для заполнения',
            'name.min' => 'Имя должно содержать минимум 2 символа',
            'name.max' => 'Имя не может быть длиннее 100 символов',
            
            'phone.required' => 'Поле "Телефон" обязательно для заполнения',
            'phone.min' => 'Номер телефона слишком короткий',
            'phone.max' => 'Номер телефона слишком длинный',
            
            'email.required' => 'Поле "Email" обязательно для заполнения',
            'email.email' => 'Некорректный формат email',
            'email.max' => 'Email не может быть длиннее 255 символов',
            
            'message.max' => 'Комментарий не может быть длиннее 2000 символов',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Имя',
            'phone' => 'Телефон',
            'email' => 'Email',
            'message' => 'Комментарий',
        ];
    }
}

