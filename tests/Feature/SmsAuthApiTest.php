<?php

namespace Tests\Feature;

use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use Mockery;

class SmsAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private $mockSmsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаём мок SMS сервиса
        $this->mockSmsService = Mockery::mock(SmsServiceInterface::class);
        $this->app->instance(SmsServiceInterface::class, $this->mockSmsService);
        
        // Очищаем rate limiter перед каждым тестом
        RateLimiter::clear('sms-send:127.0.0.1:+79001234567');
        RateLimiter::clear('sms-verify:127.0.0.1:+79001234567');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function send_code_успешно_отправляет_sms_код()
    {
        // Мокаем успешную отправку SMS
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(true);

        $response = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_12345'  // 18 символов, проходит валидацию min:10, max:64
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'message',
                    'verification_id',
                    'expires_in'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'expires_in' => 600
                ]
            ]);
    }

    /** @test */
    public function send_code_возвращает_ошибку_при_некорректном_номере()
    {
        $response = $this->postJson('/api/sms-auth/send-code', [
            'phone' => 'invalid_phone',
            'session_id' => 'test_session_123456789'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    /** @test */
    public function send_code_возвращает_ошибку_при_отсутствии_session_id()
    {
        $response = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['session_id']);
    }

    /** @test */
    public function send_code_применяет_rate_limiting()
    {
        // Мокаем успешную отправку SMS для первых запросов
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->times(3)
            ->andReturn(true);

        $requestData = [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ];

        // Первые 3 запроса должны пройти
        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson('/api/sms-auth/send-code', $requestData);
            $response->assertStatus(200);
        }

        // 4-й запрос должен быть заблокирован
        $response = $this->postJson('/api/sms-auth/send-code', $requestData);
        $response->assertStatus(429)
            ->assertJsonPath('message', function ($message) {
                return str_contains($message, 'Слишком много попыток');
            });
    }

    /** @test */
    public function verify_code_успешно_авторизует_нового_пользователя()
    {
        // Сначала отправляем код
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(true);

        $sendResponse = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ]);

        $sendResponse->assertStatus(200);
        $verificationId = $sendResponse->json('data.verification_id');

        // Получаем сгенерированный код из базы данных
        $this->assertDatabaseHas('sms_verifications', ['id' => $verificationId]);
        $verificationData = \Illuminate\Support\Facades\DB::table('sms_verifications')->where('id', $verificationId)->first();

        // Теперь проверяем код
        $verifyResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => '+79001234567',
            'code' => $verificationData->code,
            'session_id' => 'test_session_123456789'
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'message',
                    'user' => [
                        'id',
                        'name',
                        'phone',
                        'role'
                    ],
                    'token'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'phone' => '+79001234567',
                        'role' => 'customer'
                    ]
                ]
            ]);

        // Проверяем, что пользователь создан в базе
        $this->assertDatabaseHas('users', [
            'phone' => '79001234567', // Без +, так сохраняется в БД
            'role' => 'customer'
        ]);
    }

    /** @test */
    public function verify_code_авторизует_существующего_пользователя()
    {
        // Создаём существующего пользователя
        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => null,
            'phone' => '79001234567', // Без +, как хранится в БД
            'password' => bcrypt('random_password'),
            'role' => 'customer'
        ]);

        // Отправляем код
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(true);

        $sendResponse = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ]);

        $verificationId = $sendResponse->json('data.verification_id');
        $verificationData = \Illuminate\Support\Facades\DB::table('sms_verifications')->where('id', $verificationId)->first();

        // Проверяем код
        $verifyResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => '+79001234567',
            'code' => $verificationData->code,
            'session_id' => 'test_session_123456789'
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $existingUser->id)
            ->assertJsonPath('data.user.phone', '+79001234567'); // В ответе возвращается с +
    }

    /** @test */
    public function verify_code_возвращает_ошибку_при_неверном_коде()
    {
        // Отправляем код
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(true);

        $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ]);

        // Пытаемся проверить неверный код
        $response = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => '+79001234567',
            'code' => '0000',
            'session_id' => 'test_session_123456789'
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false
            ])
            ->assertJsonPath('message', function ($message) {
                return str_contains($message, 'Неверный код');
            });
    }

    /** @test */
    public function verify_code_возвращает_ошибку_при_неверной_сессии()
    {
        // Отправляем код
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(true);

        $sendResponse = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ]);

        $verificationId = $sendResponse->json('data.verification_id');
        $verificationData = \Illuminate\Support\Facades\DB::table('sms_verifications')->where('id', $verificationId)->first();

        // Пытаемся проверить код с другой сессией
        $response = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => '+79001234567',
            'code' => $verificationData->code,
            'session_id' => 'different_session'
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Неверная сессия'
            ]);
    }

    /** @test */
    public function me_возвращает_информацию_авторизованного_пользователя()
    {
        $user = User::factory()->create([
            'phone' => '+79001234567',
            'role' => 'customer'
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->getJson('/api/sms-auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'phone',
                    'role',
                    'phone_verified_at',
                    'created_at'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'phone' => '+79001234567',
                    'role' => 'customer'
                ]
            ]);
    }

    /** @test */
    public function me_возвращает_ошибку_для_неавторизованного_пользователя()
    {
        $response = $this->getJson('/api/sms-auth/me');

        $response->assertStatus(401);
    }

    /** @test */
    public function logout_успешно_удаляет_токен()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->postJson('/api/sms-auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'message' => 'Успешный выход из системы'
                ]
            ]);

        // Проверяем, что токен удален из базы данных
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => get_class($user)
        ]);
    }

    /** @test */
    public function отправка_кода_не_работает_когда_sms_сервис_недоступен()
    {
        // Мокаем неудачную отправку SMS
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(false);

        $response = $this->postJson('/api/sms-auth/send-code', [
            'phone' => '+79001234567',
            'session_id' => 'test_session_123456789'
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false
            ]);
    }
}
