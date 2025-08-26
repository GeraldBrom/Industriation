<?php

namespace Tests\Unit\Domain\Auth\Application\Services;

use App\Domain\Auth\Application\Services\TokenAuthService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private TokenAuthService $tokenAuthService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tokenAuthService = new TokenAuthService();
    }

    public function test_register_создает_нового_пользователя()
    {
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'role' => 'customer'
        ];

        $result = $this->tokenAuthService->register($userData);

        $this->assertTrue($result['success']);
        $this->assertEquals('Test User', $result['user']['name']);
        $this->assertEquals('test@example.com', $result['user']['email']);
        $this->assertEquals('customer', $result['user']['role']);
        $this->assertArrayHasKey('token', $result);
        
        // Проверяем, что пользователь создался в БД
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
            'role' => 'customer'
        ]);
    }

    public function test_login_успешная_авторизация()
    {
        // Создаем пользователя
        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer'
        ]);

        $result = $this->tokenAuthService->login('test@example.com', 'password123');

        $this->assertTrue($result['success']);
        $this->assertEquals('Test User', $result['user']['name']);
        $this->assertEquals('test@example.com', $result['user']['email']);
        $this->assertEquals('customer', $result['user']['role']);
        $this->assertArrayHasKey('token', $result);
    }

    public function test_login_неверные_данные()
    {
        // Создаем пользователя
        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer'
        ]);

        $result = $this->tokenAuthService->login('test@example.com', 'wrongpassword');

        $this->assertFalse($result['success']);
        $this->assertEquals('Неверные учетные данные', $result['message']);
        $this->assertEquals('INVALID_CREDENTIALS', $result['error_code']);
    }

    public function test_getCurrentUser_возвращает_данные_пользователя()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer'
        ]);

        $result = $this->tokenAuthService->getCurrentUser($user);

        $this->assertEquals($user->id, $result['id']);
        $this->assertEquals('Test User', $result['name']);
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals('customer', $result['role']);
    }

    public function test_validateRegistrationData_валидные_данные()
    {
        $validData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'customer'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($validData);

        $this->assertEmpty($errors);
    }

    public function test_validateRegistrationData_пустое_имя()
    {
        $invalidData = [
            'name' => '',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($invalidData);

        $this->assertArrayHasKey('name', $errors);
        $this->assertEquals('Имя обязательно для заполнения', $errors['name']);
    }

    public function test_validateRegistrationData_некорректный_email()
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($invalidData);

        $this->assertArrayHasKey('email', $errors);
        $this->assertEquals('Некорректный формат email', $errors['email']);
    }

    public function test_validateRegistrationData_существующий_email()
    {
        // Создаем пользователя с таким email
        User::create([
            'name' => 'Existing User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer'
        ]);

        $invalidData = [
            'name' => 'New User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($invalidData);

        $this->assertArrayHasKey('email', $errors);
        $this->assertEquals('Пользователь с таким email уже существует', $errors['email']);
    }

    public function test_validateRegistrationData_короткий_пароль()
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => '123',
            'password_confirmation' => '123'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($invalidData);

        $this->assertArrayHasKey('password', $errors);
        $this->assertEquals('Пароль должен содержать минимум 8 символов', $errors['password']);
    }

    public function test_validateRegistrationData_несовпадающие_пароли()
    {
        $invalidData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'differentpassword'
        ];

        $errors = $this->tokenAuthService->validateRegistrationData($invalidData);

        $this->assertArrayHasKey('password_confirmation', $errors);
        $this->assertEquals('Подтверждение пароля не совпадает', $errors['password_confirmation']);
    }

    public function test_validateLoginData_валидные_данные()
    {
        $validData = [
            'email' => 'test@example.com',
            'password' => 'password123'
        ];

        $errors = $this->tokenAuthService->validateLoginData($validData);

        $this->assertEmpty($errors);
    }

    public function test_validateLoginData_пустой_email()
    {
        $invalidData = [
            'email' => '',
            'password' => 'password123'
        ];

        $errors = $this->tokenAuthService->validateLoginData($invalidData);

        $this->assertArrayHasKey('email', $errors);
        $this->assertEquals('Email обязателен для заполнения', $errors['email']);
    }

    public function test_validateLoginData_пустой_пароль()
    {
        $invalidData = [
            'email' => 'test@example.com',
            'password' => ''
        ];

        $errors = $this->tokenAuthService->validateLoginData($invalidData);

        $this->assertArrayHasKey('password', $errors);
        $this->assertEquals('Пароль обязателен для заполнения', $errors['password']);
    }
}