<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\Services;

use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;

interface SmsServiceInterface
{
    /**
     * Отправить SMS с кодом
     */
    public function sendSms(PhoneNumber $phoneNumber, string $code): bool;

    /**
     * Проверить статус отправки SMS
     */
    public function getSmsStatus(int $smsId): ?string;
}
