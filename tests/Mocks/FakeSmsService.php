<?php

namespace Tests\Mocks;

use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;

/**
 * Фейковый SMS сервис для тестирования
 * Не отправляет реальных SMS сообщений
 */
class FakeSmsService implements SmsServiceInterface
{
    private array $sentMessages = [];
    private bool $shouldFail = false;
    private string $failureReason = 'SMS service unavailable';

    /**
     * Симулирует отправку SMS без реальной отправки
     */
    public function sendSms(PhoneNumber $phoneNumber, string $code): bool
    {
        if ($this->shouldFail) {
            return false;
        }

        // Сохраняем "отправленное" сообщение для проверки в тестах
        $this->sentMessages[] = [
            'phone' => $phoneNumber->getValue(),
            'code' => $code,
            'message' => $this->buildMessage($code),
            'sent_at' => now(),
        ];

        return true;
    }

    /**
     * В тестовом режиме всегда возвращает null
     */
    public function getSmsStatus(int $smsId): ?string
    {
        return 'delivered'; // Симулируем успешную доставку
    }

    /**
     * Получить все "отправленные" сообщения
     */
    public function getSentMessages(): array
    {
        return $this->sentMessages;
    }

    /**
     * Получить последнее "отправленное" сообщение
     */
    public function getLastSentMessage(): ?array
    {
        return empty($this->sentMessages) ? null : end($this->sentMessages);
    }

    /**
     * Получить "отправленные" сообщения для конкретного номера
     */
    public function getSentMessagesForPhone(string $phone): array
    {
        return array_filter($this->sentMessages, function ($message) use ($phone) {
            return $message['phone'] === $phone;
        });
    }

    /**
     * Проверить, был ли отправлен код на номер
     */
    public function wasCodeSentToPhone(string $phone, string $code): bool
    {
        foreach ($this->sentMessages as $message) {
            if ($message['phone'] === $phone && $message['code'] === $code) {
                return true;
            }
        }
        return false;
    }

    /**
     * Очистить историю "отправленных" сообщений
     */
    public function clearSentMessages(): void
    {
        $this->sentMessages = [];
    }

    /**
     * Заставить сервис "упасть" при следующей отправке
     */
    public function simulateFailure(string $reason = 'SMS service unavailable'): void
    {
        $this->shouldFail = true;
        $this->failureReason = $reason;
    }

    /**
     * Восстановить нормальную работу сервиса
     */
    public function simulateSuccess(): void
    {
        $this->shouldFail = false;
    }

    /**
     * Получить количество "отправленных" сообщений
     */
    public function getSentMessagesCount(): int
    {
        return count($this->sentMessages);
    }

    /**
     * Построить текст сообщения с кодом
     */
    private function buildMessage(string $code): string
    {
        $template = config('services.ssms_su.message_template', 'Ваш код для входа: {code}. Никому не сообщайте этот код.');
        return str_replace('{code}', $code, $template);
    }

    /**
     * Проверить, содержит ли сообщение правильный шаблон
     */
    public function verifyMessageTemplate(string $code): bool
    {
        $expectedMessage = $this->buildMessage($code);
        $lastMessage = $this->getLastSentMessage();
        
        return $lastMessage && $lastMessage['message'] === $expectedMessage;
    }

    /**
     * Симулировать задержку отправки (для тестов производительности)
     */
    public function simulateDelay(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }

    /**
     * Получить статистику "отправок"
     */
    public function getStatistics(): array
    {
        $phoneStats = [];
        foreach ($this->sentMessages as $message) {
            $phone = $message['phone'];
            if (!isset($phoneStats[$phone])) {
                $phoneStats[$phone] = 0;
            }
            $phoneStats[$phone]++;
        }

        return [
            'total_sent' => count($this->sentMessages),
            'unique_phones' => count($phoneStats),
            'phone_statistics' => $phoneStats,
            'is_failing' => $this->shouldFail,
            'failure_reason' => $this->failureReason,
        ];
    }
}
