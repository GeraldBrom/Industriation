<?php

declare(strict_types=1);

namespace App\Domain\Auth\Presentation\Requests;

use App\Domain\Auth\Domain\ValueObjects\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => [
                'sometimes',
                Rule::in([UserRole::ADMIN, UserRole::MANAGER, UserRole::CUSTOMER])
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Имя обязательно для заполнения',
            'name.string' => 'Имя должно быть строкой',
            'name.max' => 'Имя не может быть длиннее 255 символов',
            'email.required' => 'Email обязателен для заполнения',
            'email.email' => 'Некорректный формат email',
            'email.unique' => 'Пользователь с таким email уже существует',
            'password.required' => 'Пароль обязателен для заполнения',
            'password.min' => 'Пароль должен содержать минимум 8 символов',
            'password.confirmed' => 'Подтверждение пароля не совпадает',
            'role.in' => 'Недопустимое значение роли',
        ];
    }

    /**
     * Получить подготовленные данные для создания пользователя
     */
    public function getValidatedData(): array
    {
        $validated = $this->validated();
        
        // Устанавливаем роль по умолчанию, если не передана
        if (!isset($validated['role'])) {
            $validated['role'] = UserRole::CUSTOMER;
        }
        
        return $validated;
    }
}