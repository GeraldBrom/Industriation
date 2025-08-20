<?php

namespace Tests\Feature;

use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Mocks\FakeSmsService;
use Tests\TestCase;

/**
 * Интеграционные тесты SMS авторизации с фейковым SMS сервисом
 */
class SmsAuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsService $fakeSmsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Используем фейковый SMS сервис
        $this->fakeSmsService = new FakeSmsService();
        $this->app->instance(SmsServiceInterface::class, $this->fakeSmsService);
    }

    /** @test */
    public function полный_цикл_sms_авторизации_работает_корректно()
    {
        $phone = '+79001234567';
        $sessionId = 'integration_test_session';

        // 1. Отправляем код
        $sendResponse = $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => $sessionId
        ]);

        $sendResponse->assertStatus(200);
        
        // Проверяем, что SMS "отправлен"
        $this->assertEquals(1, $this->fakeSmsService->getSentMessagesCount());
        $lastMessage = $this->fakeSmsService->getLastSentMessage();
        $this->assertEquals('79001234567', $lastMessage['phone']); // Без + в FakeSmsService
        
        // 2. Получаем код из "отправленного" сообщения
        $sentCode = $lastMessage['code'];
        $this->assertMatchesRegularExpression('/^\d{4}$/', $sentCode); // 4 цифры согласно конфигу
        
        // 3. Проверяем шаблон сообщения
        $this->assertTrue($this->fakeSmsService->verifyMessageTemplate($sentCode));
        
        // 4. Верифицируем код
        $verifyResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => $phone,
            'code' => $sentCode,
            'session_id' => $sessionId
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'message',
                    'user' => ['id', 'name', 'phone', 'role'],
                    'token'
                ]
            ]);

        // 5. Проверяем создание пользователя
        $this->assertDatabaseHas('users', [
            'phone' => '79001234567', // Без + в БД
            'role' => 'customer'
        ]);

        // 6. Проверяем авторизацию
        $token = $verifyResponse->json('data.token');
        $meResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->getJson('/api/sms-auth/me');

        $meResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'phone' => $phone,
                    'role' => 'customer'
                ]
            ]);
    }

    /** @test */
    public function повторная_авторизация_существующего_пользователя()
    {
        $phone = '+79001234567';
        $sessionId = 'existing_user_test';

        // Создаём пользователя заранее
        $existingUser = User::create([
            'name' => 'Existing User',
            'email' => null,
            'phone' => $phone,
            'password' => bcrypt('random_password'),
            'role' => 'customer'
        ]);

        // Отправляем код
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => $sessionId
        ]);

        // Получаем код и верифицируем
        $sentCode = $this->fakeSmsService->getLastSentMessage()['code'];
        
        $verifyResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => $phone,
            'code' => $sentCode,
            'session_id' => $sessionId
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.phone', '+79001234567'); // В ответе с +
    }

    /** @test */
    public function отправка_кода_использует_правильный_шаблон_сообщения()
    {
        $phone = '+79001234567';
        
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => 'template_test'
        ]);

        $lastMessage = $this->fakeSmsService->getLastSentMessage();
        $expectedTemplate = config('services.ssms_su.message_template');
        $expectedMessage = str_replace('{code}', $lastMessage['code'], $expectedTemplate);
        
        $this->assertEquals($expectedMessage, $lastMessage['message']);
    }

    /** @test */
    public function множественные_запросы_на_один_номер_деактивируют_предыдущие_коды()
    {
        $phone = '+79001234567';
        $sessionId = 'multiple_codes_test';

        // Отправляем первый код
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => $sessionId
        ]);
        
        $firstCode = $this->fakeSmsService->getLastSentMessage()['code'];

        // Отправляем второй код
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => $sessionId
        ]);
        
        $secondCode = $this->fakeSmsService->getLastSentMessage()['code'];

        // Проверяем, что отправлены 2 SMS
        $this->assertEquals(2, $this->fakeSmsService->getSentMessagesCount());

        // Первый код должен быть недействителен
        $verifyOldResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => $phone,
            'code' => $firstCode,
            'session_id' => $sessionId
        ]);

        $verifyOldResponse->assertStatus(400);

        // Второй код должен работать
        $verifyNewResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => $phone,
            'code' => $secondCode,
            'session_id' => $sessionId
        ]);

        $verifyNewResponse->assertStatus(200);
    }

    /** @test */
    public function система_обрабатывает_недоступность_sms_сервиса()
    {
        $phone = '+79001234567';
        
        // Симулируем падение SMS сервиса
        $this->fakeSmsService->simulateFailure('API unavailable');

        $response = $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => 'failure_test'
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false
            ]);

        // Проверяем, что SMS не был "отправлен"
        $this->assertEquals(0, $this->fakeSmsService->getSentMessagesCount());
    }

    /** @test */
    public function статистика_отправленных_сообщений()
    {
        $phones = ['+79001234567', '+79001234568', '+79001234567']; // Повтор номера

        foreach ($phones as $phone) {
            $this->postJson('/api/sms-auth/send-code', [
                'phone' => $phone,
                'session_id' => 'stats_test_' . uniqid()
            ]);
        }

        $stats = $this->fakeSmsService->getStatistics();
        
        $this->assertEquals(3, $stats['total_sent']);
        $this->assertEquals(2, $stats['unique_phones']);
        $this->assertEquals(2, $stats['phone_statistics']['79001234567']); // Без + в статистике
        $this->assertEquals(1, $stats['phone_statistics']['79001234568']); // Без + в статистике
    }

    /** @test */
    public function длина_генерируемого_кода_соответствует_конфигурации()
    {
        $phone = '+79001234567';
        
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => 'length_test'
        ]);

        $sentCode = $this->fakeSmsService->getLastSentMessage()['code'];
        $expectedLength = config('services.ssms_su.code_length', 6);
        
        $this->assertEquals($expectedLength, strlen($sentCode));
        $this->assertMatchesRegularExpression('/^\d{' . $expectedLength . '}$/', $sentCode);
    }

    /** @test */
    public function logout_корректно_завершает_сессию()
    {
        $phone = '+79001234567';
        
        // Авторизуемся
        $this->postJson('/api/sms-auth/send-code', [
            'phone' => $phone,
            'session_id' => 'logout_test'
        ]);
        
        $code = $this->fakeSmsService->getLastSentMessage()['code'];
        
        $verifyResponse = $this->postJson('/api/sms-auth/verify-code', [
            'phone' => $phone,
            'code' => $code,
            'session_id' => 'logout_test'
        ]);

        $token = $verifyResponse->json('data.token');

        // Выходим
        $logoutResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->postJson('/api/sms-auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'message' => 'Успешный выход из системы'
                ]
            ]);

        // Проверяем, что токен больше не работает
        $meResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token
        ])->getJson('/api/sms-auth/me');

        // Проверяем, что токен удален из базы данных
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => 'App\\Models\\User'
        ]);
    }
}
