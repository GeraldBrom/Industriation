<?php

namespace Tests\Unit\Domain\Auth\Application\Services;

use App\Domain\Auth\Application\Services\SmsAuthService;
use App\Domain\Auth\Domain\Entities\SmsVerification;
use App\Domain\Auth\Domain\Repositories\SmsVerificationRepositoryInterface;
use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use App\Domain\Auth\Domain\ValueObjects\SessionId;
use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use Mockery;
use Tests\TestCase;

class SmsAuthServiceTest extends TestCase
{
    private $mockRepository;
    private $mockSmsService;
    private SmsAuthService $smsAuthService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockRepository = Mockery::mock(SmsVerificationRepositoryInterface::class);
        $this->mockSmsService = Mockery::mock(SmsServiceInterface::class);
        
        $this->smsAuthService = new SmsAuthService(
            $this->mockRepository,
            $this->mockSmsService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    
    // public function test_sendVerificationCode_успешно_отправляет_код()
    // {
    //     $phone = '+79001234567';
    //     $sessionId = 'test_session_123';

    //     // Мокаем проверку лимитов
    //     $this->mockRepository
    //         ->shouldReceive('countByPhoneInPeriod')
    //         ->once()
    //         ->andReturn(0);

    //     $this->mockRepository
    //         ->shouldReceive('countBySessionInPeriod')
    //         ->once()
    //         ->andReturn(0);

    //     // Мокаем деактивацию предыдущих кодов
    //     $this->mockRepository
    //         ->shouldReceive('deactivatePreviousForPhone')
    //         ->once();

    //     // Мокаем сохранение верификации
    //     $mockVerification = Mockery::mock(SmsVerification::class);
    //     $mockVerification->shouldReceive('getId')->andReturn(123);
        
    //     $this->mockRepository
    //         ->shouldReceive('save')
    //         ->once()
    //         ->andReturn($mockVerification);

    //     // Мокаем отправку SMS
    //     $this->mockSmsService
    //         ->shouldReceive('sendSms')
    //         ->once()
    //         ->andReturn(true);

    //     $result = $this->smsAuthService->sendVerificationCode($phone, $sessionId);

    //     $this->assertTrue($result['success']);
    //     $this->assertStringContainsString('Код отправлен на номер', $result['message']);
    //     $this->assertEquals(123, $result['verification_id']);
    //     $this->assertEquals(600, $result['expires_in']);
    // }

    
    public function test_sendVerificationCode_возвращает_ошибку_при_превышении_лимита_по_номеру()
    {
        $phone = '+79001234567';
        $sessionId = 'test_session_123';

        // Мокаем превышение лимита по номеру (лимит в конфиге - 20)
        $this->mockRepository
            ->shouldReceive('countByPhoneInPeriod')
            ->once()
            ->andReturn(25);

        $result = $this->smsAuthService->sendVerificationCode($phone, $sessionId);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Превышен лимит запросов для этого номера', $result['message']);
    }

    
    public function test_sendVerificationCode_возвращает_ошибку_при_неудачной_отправке_sms()
    {
        $phone = '+79001234567';
        $sessionId = 'test_session_123';

        $this->mockRepository
            ->shouldReceive('countByPhoneInPeriod')
            ->once()
            ->andReturn(0);

        $this->mockRepository
            ->shouldReceive('countBySessionInPeriod')
            ->once()
            ->andReturn(0);

        $this->mockRepository
            ->shouldReceive('deactivatePreviousForPhone')
            ->once();

        $mockVerification = Mockery::mock(SmsVerification::class);
        $mockVerification->shouldReceive('getId')->andReturn(123);
        
        $this->mockRepository
            ->shouldReceive('save')
            ->once()
            ->andReturn($mockVerification);

        // Мокаем неудачную отправку SMS
        $this->mockSmsService
            ->shouldReceive('sendSms')
            ->once()
            ->andReturn(false);

        $result = $this->smsAuthService->sendVerificationCode($phone, $sessionId);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Не удалось отправить SMS', $result['message']);
    }

    
    public function test_verifyCodeAndAuthenticate_возвращает_ошибку_при_отсутствии_верификации()
    {
        $phone = '+79001234567';
        $code = '1234';
        $sessionId = 'test_session_123';

        $this->mockRepository
            ->shouldReceive('findByPhoneAndCode')
            ->once()
            ->andReturn(null);

        $result = $this->smsAuthService->verifyCodeAndAuthenticate($phone, $code, $sessionId);

        $this->assertFalse($result['success']);
        $this->assertEquals('Неверный код или код истек', $result['message']);
    }

    
    public function test_verifyCodeAndAuthenticate_возвращает_ошибку_при_неверной_сессии()
    {
        $phone = '+79001234567';
        $code = '1234';
        $sessionId = 'test_session_123';

        $mockVerification = Mockery::mock(SmsVerification::class);
        $mockSessionId = Mockery::mock(SessionId::class);
        $mockSessionId->shouldReceive('equals')->andReturn(false);
        
        $mockVerification->shouldReceive('getSessionId')->andReturn($mockSessionId);

        $this->mockRepository
            ->shouldReceive('findByPhoneAndCode')
            ->once()
            ->andReturn($mockVerification);

        $result = $this->smsAuthService->verifyCodeAndAuthenticate($phone, $code, $sessionId);

        $this->assertFalse($result['success']);
        $this->assertEquals('Неверная сессия', $result['message']);
    }

    
    public function test_verifyCodeAndAuthenticate_возвращает_ошибку_при_неверном_коде()
    {
        $phone = '+79001234567';
        $code = '1234';
        $sessionId = 'test_session_123';

        $mockVerification = Mockery::mock(SmsVerification::class);
        $mockSessionId = Mockery::mock(SessionId::class);
        $mockSessionId->shouldReceive('equals')->andReturn(true);
        
        $mockVerification->shouldReceive('getSessionId')->andReturn($mockSessionId);
        $mockVerification->shouldReceive('verify')->with($code)->andReturn(false);
        $mockVerification->shouldReceive('getAttemptsLeft')->andReturn(2);

        $this->mockRepository
            ->shouldReceive('findByPhoneAndCode')
            ->once()
            ->andReturn($mockVerification);

        $this->mockRepository
            ->shouldReceive('save')
            ->once()
            ->andReturn($mockVerification);

        $result = $this->smsAuthService->verifyCodeAndAuthenticate($phone, $code, $sessionId);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Неверный код. Осталось попыток: 2', $result['message']);
    }

    
    public function test_cleanupExpiredVerifications_удаляет_истекшие_записи()
    {
        $deletedCount = 5;

        $this->mockRepository
            ->shouldReceive('deleteExpired')
            ->once()
            ->andReturn($deletedCount);

        $result = $this->smsAuthService->cleanupExpiredVerifications();

        $this->assertEquals($deletedCount, $result);
    }
}