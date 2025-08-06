<?php

declare(strict_types=1);

namespace App\Domain\Users\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserUpdateRequest extends FormRequest
{
    /**
     * Определить, может ли пользователь делать этот запрос
     */
    public function authorize(): bool
    {
        return true; // Авторизация проверяется в контроллере
    }

    /**
     * Получить правила валидации для запроса
     */
    public function rules(): array
    {
        $userId = $this->route('id'); // Получаем ID из роута
        
        return [
            'name' => 'sometimes|string|max:255',
            'email' => "sometimes|string|email|max:255|unique:users,email,{$userId}",
            'role' => 'sometimes|in:admin,manager,customer',
        ];
    }

    /**
     * Получить сообщения об ошибках валидации
     */
    public function messages(): array
    {
        return [
            'name.string' => 'Имя должно быть строкой',
            'name.max' => 'Имя не должно превышать 255 символов',
            
            'email.email' => 'Email должен быть действительным адресом электронной почты',
            'email.max' => 'Email не должен превышать 255 символов',
            'email.unique' => 'Пользователь с таким email уже существует',
            
            'role.in' => 'Роль должна быть одной из: admin, manager, customer',
        ];
    }
}
