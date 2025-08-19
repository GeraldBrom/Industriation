<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\Entities;

use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use App\Domain\Auth\Domain\ValueObjects\SessionId;

class SmsVerification
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';

    private ?\DateTimeImmutable $verifiedAt = null;
    private int $attemptCount = 0;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $expiresAt;

    public function __construct(
        private int $id,
        private PhoneNumber $phoneNumber,
        private SmsCode $code,
        private SessionId $sessionId,
        private string $status = self::STATUS_PENDING,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $expiresAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->expiresAt = $expiresAt ?? $this->createdAt->modify('+10 minutes'); // Код действителен 10 минут
        $this->updatedAt = $updatedAt ?? $this->createdAt;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPhoneNumber(): PhoneNumber
    {
        return $this->phoneNumber;
    }

    public function getCode(): SmsCode
    {
        return $this->code;
    }

    public function getSessionId(): SessionId
    {
        return $this->sessionId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function getAttemptCount(): int
    {
        return $this->attemptCount;
    }

    public function isExpired(): bool
    {
        return new \DateTimeImmutable() > $this->expiresAt;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING && !$this->isExpired();
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function verify(string $inputCode): bool
    {
        $this->incrementAttempt();

        if ($this->isExpired()) {
            $this->markAsExpired();
            return false;
        }

        if (!$this->code->verify($inputCode)) {
            if ($this->attemptCount >= 3) {
                $this->markAsFailed();
            }
            return false;
        }

        $this->markAsVerified();
        return true;
    }

    public function incrementAttempt(): void
    {
        $this->attemptCount++;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsVerified(): void
    {
        $this->status = self::STATUS_VERIFIED;
        $this->verifiedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsExpired(): void
    {
        $this->status = self::STATUS_EXPIRED;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsFailed(): void
    {
        $this->status = self::STATUS_FAILED;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function canAttempt(): bool
    {
        return $this->isPending() && $this->attemptCount < 3;
    }

    public function getAttemptsLeft(): int
    {
        return max(0, 3 - $this->attemptCount);
    }
}
