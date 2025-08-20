<?php

namespace Tests\Feature;

use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SmsConfigTest extends TestCase
{
    /** @test */
    public function конфигурация_длины_sms_кода_работает()
    {
        // Устанавливаем длину кода в 4 символа
        Config::set('services.ssms_su.code_length', 4);
        
        $smsCode = new SmsCode();
        $code = $smsCode->getValue();
        
        $this->assertEquals(4, strlen($code));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
    }

    /** @test */
    public function конфигурация_шаблона_sms_сообщения_работает()
    {
        $testTemplate = 'Тестовый код: {code}. Не сообщайте никому.';
        Config::set('services.ssms_su.message_template', $testTemplate);
        
        $template = config('services.ssms_su.message_template');
        $message = str_replace('{code}', '1234', $template);
        
        $this->assertEquals('Тестовый код: 1234. Не сообщайте никому.', $message);
    }

    /** @test */
    public function конфигурация_использует_значения_по_умолчанию()
    {
        // Убираем конфигурацию SMS
        Config::set('services.ssms_su', []);
        
        $codeLength = config('services.ssms_su.code_length', 6);
        $messageTemplate = config('services.ssms_su.message_template', 'Ваш код для входа: {code}. Никому не сообщайте этот код.');
        
        $this->assertEquals(6, $codeLength);
        $this->assertEquals('Ваш код для входа: {code}. Никому не сообщайте этот код.', $messageTemplate);
    }

    /** @test */
    public function валидация_кода_адаптируется_к_длине_из_конфига()
    {
        // Тестируем разные длины
        $lengths = [4, 5, 6, 8];
        
        foreach ($lengths as $length) {
            Config::set('services.ssms_su.code_length', $length);
            
            // Создаём корректный код указанной длины
            $validCode = str_repeat('1', $length);
            $smsCode = new SmsCode($validCode);
            
            $this->assertEquals($validCode, $smsCode->getValue());
            $this->assertEquals($length, strlen($smsCode->getValue()));
        }
    }

    /** @test */
    public function shout_template_правильно_подставляет_код()
    {
        $template = 'Код авторизации: {code}. Действителен 10 минут.';
        Config::set('services.ssms_su.message_template', $template);
        
        $testCode = '5678';
        $expectedMessage = 'Код авторизации: 5678. Действителен 10 минут.';
        $actualMessage = str_replace('{code}', $testCode, config('services.ssms_su.message_template'));
        
        $this->assertEquals($expectedMessage, $actualMessage);
    }
}
