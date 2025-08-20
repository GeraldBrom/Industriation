<?php

declare(strict_types=1);

namespace App\Domain\Auth\Infrastructure\Services;

use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SsmsSuSmsService implements SmsServiceInterface
{
    private string $apiUrl;
    private string $email;
    private string $password;
    private string $sender;

    public function __construct()
    {
        // Получаем значения конфигурации с дефолтными значениями
        $this->apiUrl = config('services.ssms_su.api_url', 'https://api2.ssms.su');
        $this->email = config('services.ssms_su.email', '');
        $this->password = config('services.ssms_su.password', '');
        $this->sender = config('services.ssms_su.sender', 'SMS');
    }

    public function sendSms(PhoneNumber $phoneNumber, string $code): bool
    {
        try {
            // Проверяем что есть необходимые данные для отправки
            if (empty($this->email) || empty($this->password)) {
                Log::warning('SSMS.SU credentials not configured', [
                    'phone' => $phoneNumber->getMasked(),
                    'has_email' => !empty($this->email),
                    'has_password' => !empty($this->password),
                ]);
                return false;
            }

            $messageTemplate = config('services.ssms_su.message_template', 'Ваш код для входа: {code}. Никому не сообщайте этот код.');
            $message = str_replace('{code}', $code, $messageTemplate);
            
            // Используем GET запрос с параметрами в URL как в вашем примере
            $url = $this->apiUrl . '?' . http_build_query([
                'method' => 'push_msg',
                'format' => 'json',
                'email' => $this->email,
                'password' => $this->password,
                'phone' => $phoneNumber->getValue(),
                'text' => $message,
                'sender_name' => $this->sender,
                'priority' => 2,
            ]);
            
            $response = Http::timeout(30)->get($url);

            if (!$response->successful()) {
                Log::error('SSMS.SU API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'phone' => $phoneNumber->getMasked(),
                ]);
                return false;
            }

            $data = $response->json();
            
            // Логируем полный ответ для отладки
            Log::info('SSMS.SU API response', [
                'response' => $data,
                'phone' => $phoneNumber->getMasked(),
            ]);
            
            // SSMS.SU может возвращать разные форматы ответа
            // Проверяем на массив [error_code, parts_count, cost, sms_id]
            if (is_array($data) && count($data) >= 4) {
                $errorCode = $data[0];
                if ($errorCode == 0) {
                    $smsId = $data[3];
                    Log::info('SMS sent successfully (array format)', [
                        'sms_id' => $smsId,
                        'phone' => $phoneNumber->getMasked(),
                        'cost' => $data[2],
                    ]);
                    return true;
                } else {
                    Log::error('SSMS.SU API returned error (array format)', [
                        'error_code' => $errorCode,
                        'phone' => $phoneNumber->getMasked(),
                    ]);
                    return false;
                }
            }
            
            // Проверяем на объект с полями success/error
            if (is_array($data) && isset($data['success'])) {
                if ($data['success']) {
                    Log::info('SMS sent successfully (object format)', [
                        'response' => $data,
                        'phone' => $phoneNumber->getMasked(),
                    ]);
                    return true;
                } else {
                    Log::error('SSMS.SU API returned error (object format)', [
                        'error' => $data['error'] ?? 'Unknown error',
                        'phone' => $phoneNumber->getMasked(),
                    ]);
                    return false;
                }
            }
            
            // Если SMS пришло, но формат ответа неожиданный - считаем успехом
            Log::warning('SSMS.SU unexpected response format, but assuming success', [
                'response' => $data,
                'phone' => $phoneNumber->getMasked(),
            ]);
            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send SMS', [
                'error' => $e->getMessage(),
                'phone' => $phoneNumber->getMasked(),
            ]);
            return false;
        }
    }

    public function getSmsStatus(int $smsId): ?string
    {
        try {
            // Проверяем что есть необходимые данные для запроса статуса
            if (empty($this->email) || empty($this->password)) {
                Log::warning('SSMS.SU credentials not configured for status check', [
                    'sms_id' => $smsId,
                    'has_email' => !empty($this->email),
                    'has_password' => !empty($this->password),
                ]);
                return null;
            }

            $url = $this->apiUrl . '?' . http_build_query([
                'method' => 'status',
                'format' => 'json',
                'email' => $this->email,
                'password' => $this->password,
                'sms_id' => $smsId,
            ]);
            
            $response = Http::timeout(30)->get($url);

            if (!$response->successful()) {
                Log::error('SSMS.SU status API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'sms_id' => $smsId,
                ]);
                return null;
            }

            $data = $response->json();
            
            // Возвращает статус доставки
            return $data['status'] ?? null;

        } catch (\Exception $e) {
            Log::error('Failed to get SMS status', [
                'error' => $e->getMessage(),
                'sms_id' => $smsId,
            ]);
            return null;
        }
    }
}
