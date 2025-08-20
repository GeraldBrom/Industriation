<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\Repositories;

use App\Domain\Auth\Domain\Entities\SmsVerification;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use App\Domain\Auth\Domain\ValueObjects\SessionId;

interface SmsVerificationRepositoryInterface
{
    /**
     * Сохранить SMS верификацию
     */
    public function save(SmsVerification $verification): SmsVerification;

    /**
     * Найти по ID
     */
    public function findById(int $id): ?SmsVerification;

    /**
     * Найти активную верификацию по номеру телефона
     */
    public function findActiveByPhone(PhoneNumber $phoneNumber): ?SmsVerification;

    /**
     * Найти по номеру телефона и коду
     */
    public function findByPhoneAndCode(PhoneNumber $phoneNumber, string $code): ?SmsVerification;

    /**
     * Найти по ID сессии
     */
    public function findBySessionId(SessionId $sessionId): ?SmsVerification;

    /**
     * Подсчитать количество запросов от номера за период
     */
    public function countByPhoneInPeriod(PhoneNumber $phoneNumber, \DateTimeImmutable $since): int;

    /**
     * Подсчитать количество запросов от сессии за период
     */
    public function countBySessionInPeriod(SessionId $sessionId, \DateTimeImmutable $since): int;

    /**
     * Удалить истекшие записи
     */
    public function deleteExpired(): int;

    /**
     * Деактивировать предыдущие верификации для номера
     */
    public function deactivatePreviousForPhone(PhoneNumber $phoneNumber): int;
}
