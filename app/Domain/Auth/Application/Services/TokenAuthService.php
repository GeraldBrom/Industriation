<?php

declare(strict_types=1);

namespace App\Domain\Auth\Application\Services;

use App\Domain\Auth\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Domain\ValueObjects\Email;
use App\Domain\Auth\Domain\ValueObjects\Password;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class TokenAuthService
{
    public function __construct(
        private ?UserRepositoryInterface $userRepository = null
    ) {}

    /**
     * Регистрация нового пользователя
     */
    public function register(array $userData): array
    {
        $user = User::create([
            'name' => $userData['name'],
            'email' => $userData['email'],
            'password' => Hash::make($userData['password']),
            'role' => $userData['role'] ?? 'customer',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
        ];
    }

    /**
     * Вход пользователя
     */
    public function login(string $email, string $password): array
    {
        if (!Auth::attempt(['email' => $email, 'password' => $password])) {
            return [
                'success' => false,
                'message' => 'Неверные учетные данные',
                'error_code' => 'INVALID_CREDENTIALS'
            ];
        }

        $user = Auth::user();
        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
        ];
    }

    /**
     * Получение информации о текущем пользователе
     */
    public function getCurrentUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'email_verified_at' => $user->email_verified_at,
            'created_at' => $user->created_at,
        ];
    }

    /**
     * Выход пользователя
     */
    public function logout(User $user): array
    {
        $user->currentAccessToken()->delete();

        return [
            'success' => true,
            'message' => 'Успешный выход из системы'
        ];
    }

    /**
     * Выход из всех устройств
     */
    public function logoutAll(User $user): array
    {
        $user->tokens()->delete();

        return [
            'success' => true,
            'message' => 'Успешный выход из всех устройств'
        ];
    }

    /**
     * Валидация данных для регистрации
     */
    public function validateRegistrationData(array $data): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors['name'] = 'Имя обязательно для заполнения';
        }

        if (empty($data['email'])) {
            $errors['email'] = 'Email обязателен для заполнения';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Некорректный формат email';
        } elseif (User::where('email', $data['email'])->exists()) {
            $errors['email'] = 'Пользователь с таким email уже существует';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Пароль обязателен для заполнения';
        } elseif (strlen($data['password']) < 8) {
            $errors['password'] = 'Пароль должен содержать минимум 8 символов';
        }

        if (empty($data['password_confirmation']) || $data['password'] !== $data['password_confirmation']) {
            $errors['password_confirmation'] = 'Подтверждение пароля не совпадает';
        }

        if (isset($data['role']) && !in_array($data['role'], ['admin', 'manager', 'customer'])) {
            $errors['role'] = 'Недопустимое значение роли';
        }

        return $errors;
    }

    /**
     * Валидация данных для входа
     */
    public function validateLoginData(array $data): array
    {
        $errors = [];

        if (empty($data['email'])) {
            $errors['email'] = 'Email обязателен для заполнения';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Некорректный формат email';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Пароль обязателен для заполнения';
        }

        return $errors;
    }
}