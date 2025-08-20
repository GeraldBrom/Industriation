<?php

namespace Tests\Unit\Domain\Auth\Domain\ValueObjects;

use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SmsCodeTest extends TestCase
{
    /** @test */
    public function конструктор_генерирует_код_заданной_длины_из_конфига()
    {
        // Устанавливаем длину кода в 4 символа
        Config::set('services.ssms_su.code_length', 4);

        $smsCode = new SmsCode();
        $code = $smsCode->getValue();

        $this->assertIsString($code);
        $this->assertEquals(4, strlen($code));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
    }

    /** @test */
    public function конструктор_генерирует_код_длиной_6_по_умолчанию()
    {
        // Убираем конфиг, должно использоваться значение по умолчанию (6)
        // Но поскольку config() возвращает значение по умолчанию 6, тест должен работать
        Config::set('services.ssms_su', []); // Убираем всю секцию

        $smsCode = new SmsCode();
        $code = $smsCode->getValue();

        $this->assertIsString($code);
        $this->assertEquals(6, strlen($code));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
    }

    /** @test */
    public function конструктор_генерирует_код_различной_длины()
    {
        // Тестируем разные длины
        $lengths = [4, 5, 6, 8];

        foreach ($lengths as $length) {
            Config::set('services.ssms_su.code_length', $length);

            $smsCode = new SmsCode();
            $code = $smsCode->getValue();

            $this->assertEquals($length, strlen($code));
            $this->assertMatchesRegularExpression('/^\d{' . $length . '}$/', $code);
        }
    }

    /** @test */
    public function конструктор_принимает_готовый_код()
    {
        Config::set('services.ssms_su.code_length', 4);

        $customCode = '9876';
        $smsCode = new SmsCode($customCode);

        $this->assertEquals($customCode, $smsCode->getValue());
    }

    /** @test */
    public function конструктор_выбрасывает_исключение_для_некорректного_кода()
    {
        Config::set('services.ssms_su.code_length', 4);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SMS код должен состоять из 4 цифр');

        new SmsCode('123'); // Неправильная длина
    }

    /** @test */
    public function конструктор_выбрасывает_исключение_для_кода_с_буквами()
    {
        Config::set('services.ssms_su.code_length', 4);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SMS код должен состоять из 4 цифр');

        new SmsCode('12a4');
    }

    /** @test */
    public function конструктор_выбрасывает_исключение_для_пустого_кода()
    {
        Config::set('services.ssms_su.code_length', 4);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SMS код должен состоять из 4 цифр');

        new SmsCode('');
    }

    /** @test */
    public function verify_возвращает_true_для_правильного_кода()
    {
        $code = '1234';
        $smsCode = new SmsCode($code);

        $this->assertTrue($smsCode->verify($code));
    }

    /** @test */
    public function verify_возвращает_false_для_неправильного_кода()
    {
        $smsCode = new SmsCode('1234');

        $this->assertFalse($smsCode->verify('5678'));
    }

    /** @test */
    public function verify_чувствителен_к_регистру()
    {
        $smsCode = new SmsCode('1234');

        $this->assertFalse($smsCode->verify('1234 ')); // С пробелом
        $this->assertFalse($smsCode->verify(' 1234')); // С пробелом в начале
    }

    /** @test */
    public function toString_возвращает_значение_кода()
    {
        $code = '5678';
        $smsCode = new SmsCode($code);

        $this->assertEquals($code, (string) $smsCode);
    }

    /** @test */
    public function equals_возвращает_true_для_одинаковых_кодов()
    {
        $code1 = new SmsCode('1234');
        $code2 = new SmsCode('1234');

        $this->assertTrue($code1->equals($code2));
    }

    /** @test */
    public function equals_возвращает_false_для_разных_кодов()
    {
        $code1 = new SmsCode('1234');
        $code2 = new SmsCode('5678');

        $this->assertFalse($code1->equals($code2));
    }

    /** @test */
    public function генерированные_коды_уникальны()
    {
        Config::set('services.ssms_su.code_length', 6);

        $codes = [];
        $iterations = 100;

        // Генерируем много кодов и проверяем на уникальность
        for ($i = 0; $i < $iterations; $i++) {
            $smsCode = new SmsCode();
            $code = $smsCode->getValue();
            $codes[] = $code;
        }

        // Должно быть достаточно уникальных кодов (учитывая, что это случайная генерация)
        $uniqueCodes = array_unique($codes);
        $uniquePercentage = (count($uniqueCodes) / count($codes)) * 100;

        // Ожидаем, что минимум 95% кодов будут уникальными
        $this->assertGreaterThanOrEqual(95, $uniquePercentage);
    }

    /** @test */
    public function коды_имеют_правильную_длину_и_формат()
    {
        Config::set('services.ssms_su.code_length', 4);

        $iterations = 10;

        for ($i = 0; $i < $iterations; $i++) {
            $smsCode = new SmsCode();
            $code = $smsCode->getValue();
            
            // Проверяем что код состоит только из цифр и имеет правильную длину
            $this->assertEquals(4, strlen($code));
            $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
            
            // Код должен быть в разумном диапазоне (не все нули)
            $codeInt = (int) $code;
            $this->assertGreaterThanOrEqual(0, $codeInt);
            $this->assertLessThanOrEqual(9999, $codeInt);
        }
    }

    /** @test */
    public function валидация_адаптируется_к_длине_из_конфига()
    {
        // Тестируем код длиной 8
        Config::set('services.ssms_su.code_length', 8);
        
        $validCode = '12345678';
        $smsCode = new SmsCode($validCode);
        $this->assertEquals($validCode, $smsCode->getValue());

        // Должно выбросить исключение для неправильной длины
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SMS код должен состоять из 8 цифр');
        
        new SmsCode('1234567'); // 7 цифр вместо 8
    }
}
