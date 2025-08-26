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
        $this->tokenAuthService = $this->app->make(TokenAuthService::class);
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

    public function test_register_дубликат_email()
    {
        // Создаем пользователя с таким email
        User::create([
            'name' => 'Existing User',
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer'
        ]);

        $userData = [
            'name' => 'New User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'role' => 'customer'
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Пользователь с таким email уже существует');

        $this->tokenAuthService->register($userData);
    }
}