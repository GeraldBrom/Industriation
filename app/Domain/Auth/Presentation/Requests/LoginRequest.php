<?php

declare(strict_types=1);

namespace App\Domain\Auth\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email обязателен для заполнения',
            'email.email' => 'Некорректный формат email',
            'email.max' => 'Email не может быть длиннее 255 символов',
            'password.required' => 'Пароль обязателен для заполнения',
            'password.string' => 'Пароль должен быть строкой',
            'password.min' => 'Пароль не может быть пустым',
        ];
    }

    /**
     * Получить email из запроса
     */
    public function getEmail(): string
    {
        return $this->validated('email');
    }

    /**
     * Получить пароль из запроса
     */
    public function getPassword(): string
    {
        return $this->validated('password');
    }
}
