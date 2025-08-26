<?php

declare(strict_types=1);

namespace App\Domain\Auth\Application\Services;

use App\Domain\Auth\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Domain\ValueObjects\Email;
use App\Domain\Auth\Domain\ValueObjects\Password;
use App\Domain\Auth\Domain\ValueObjects\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class TokenAuthService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    /**
     * Регистрация нового пользователя
     */
    public function register(array $userData): array
    {
        $email = new Email($userData['email']);
        $password = Password::fromPlain($userData['password']);
        $role = new UserRole($userData['role'] ?? UserRole::CUSTOMER);

        // Проверяем, что пользователь с таким email не существует
        if ($this->userRepository->existsByEmail($email)) {
            throw new InvalidArgumentException('Пользователь с таким email уже существует');
        }

        $user = $this->userRepository->create([
            'name' => $userData['name'],
            'email' => $email->getValue(),
            'password' => $password->getHashedValue(),
            'role' => $role->getValue(),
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
    public function login(string $emailString, string $passwordString): array
    {
        $email = new Email($emailString);
        $password = Password::fromPlain($passwordString);

        // Находим пользователя по email
        $user = $this->userRepository->findByEmail($email);
        if (!$user) {
            return [
                'success' => false,
                'message' => 'Неверные учетные данные',
                'error_code' => 'INVALID_CREDENTIALS'
            ];
        }

        // Проверяем пароль
        $storedPassword = Password::fromHash($user->password);
        if (!$storedPassword->verify($passwordString)) {
            return [
                'success' => false,
                'message' => 'Неверные учетные данные',
                'error_code' => 'INVALID_CREDENTIALS'
            ];
        }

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

}