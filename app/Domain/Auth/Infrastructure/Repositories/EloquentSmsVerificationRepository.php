<?php

declare(strict_types=1);

namespace App\Domain\Auth\Infrastructure\Repositories;

use App\Domain\Auth\Domain\Entities\SmsVerification;
use App\Domain\Auth\Domain\Repositories\SmsVerificationRepositoryInterface;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use App\Domain\Auth\Domain\ValueObjects\SessionId;
use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use Illuminate\Support\Facades\DB;

class EloquentSmsVerificationRepository implements SmsVerificationRepositoryInterface
{
    private string $table = 'sms_verifications';

    public function save(SmsVerification $verification): SmsVerification
    {
        $data = [
            'phone_number' => $verification->getPhoneNumber()->getValue(),
            'code' => $verification->getCode()->getValue(),
            'session_id' => $verification->getSessionId()->getValue(),
            'status' => $verification->getStatus(),
            'attempt_count' => $verification->getAttemptCount(),
            'created_at' => $verification->getCreatedAt()->format('Y-m-d H:i:s'),
            'expires_at' => $verification->getExpiresAt()->format('Y-m-d H:i:s'),
            'updated_at' => $verification->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'verified_at' => $verification->getVerifiedAt()?->format('Y-m-d H:i:s'),
        ];

        if ($verification->getId() === 0) {
            // Создание новой записи
            $id = DB::table($this->table)->insertGetId($data);
            
            return new SmsVerification(
                $id,
                $verification->getPhoneNumber(),
                $verification->getCode(),
                $verification->getSessionId(),
                $verification->getStatus(),
                $verification->getCreatedAt(),
                $verification->getExpiresAt(),
                $verification->getUpdatedAt()
            );
        } else {
            // Обновление существующей записи
            DB::table($this->table)
                ->where('id', $verification->getId())
                ->update($data);
            
            return $verification;
        }
    }

    public function findById(int $id): ?SmsVerification
    {
        $data = DB::table($this->table)->where('id', $id)->first();
        
        return $data ? $this->mapToEntity($data) : null;
    }

    public function findActiveByPhone(PhoneNumber $phoneNumber): ?SmsVerification
    {
        $data = DB::table($this->table)
            ->where('phone_number', $phoneNumber->getValue())
            ->where('status', SmsVerification::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->orderBy('created_at', 'desc')
            ->first();
        
        return $data ? $this->mapToEntity($data) : null;
    }

    public function findByPhoneAndCode(PhoneNumber $phoneNumber, string $code): ?SmsVerification
    {
        $data = DB::table($this->table)
            ->where('phone_number', $phoneNumber->getValue())
            ->where('code', $code)
            ->where('status', SmsVerification::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->first();
        
        return $data ? $this->mapToEntity($data) : null;
    }

    public function findBySessionId(SessionId $sessionId): ?SmsVerification
    {
        $data = DB::table($this->table)
            ->where('session_id', $sessionId->getValue())
            ->orderBy('created_at', 'desc')
            ->first();
        
        return $data ? $this->mapToEntity($data) : null;
    }

    public function countByPhoneInPeriod(PhoneNumber $phoneNumber, \DateTimeImmutable $since): int
    {
        return DB::table($this->table)
            ->where('phone_number', $phoneNumber->getValue())
            ->where('created_at', '>=', $since->format('Y-m-d H:i:s'))
            ->count();
    }

    public function countBySessionInPeriod(SessionId $sessionId, \DateTimeImmutable $since): int
    {
        return DB::table($this->table)
            ->where('session_id', $sessionId->getValue())
            ->where('created_at', '>=', $since->format('Y-m-d H:i:s'))
            ->count();
    }

    public function deleteExpired(): int
    {
        return DB::table($this->table)
            ->where('expires_at', '<', now())
            ->delete();
    }

    public function deactivatePreviousForPhone(PhoneNumber $phoneNumber): int
    {
        return DB::table($this->table)
            ->where('phone_number', $phoneNumber->getValue())
            ->where('status', SmsVerification::STATUS_PENDING)
            ->update([
                'status' => SmsVerification::STATUS_EXPIRED,
                'updated_at' => now(),
            ]);
    }

    private function mapToEntity($data): SmsVerification
    {
        $reflection = new \ReflectionClass(SmsVerification::class);
        $instance = $reflection->newInstanceWithoutConstructor();

        // Устанавливаем приватные свойства через рефлексию
        $this->setPrivateProperty($instance, 'id', (int) $data->id);
        $this->setPrivateProperty($instance, 'phoneNumber', new PhoneNumber($data->phone_number));
        $this->setPrivateProperty($instance, 'code', new SmsCode($data->code));
        $this->setPrivateProperty($instance, 'sessionId', new SessionId($data->session_id));
        $this->setPrivateProperty($instance, 'status', $data->status);
        $this->setPrivateProperty($instance, 'attemptCount', (int) $data->attempt_count);
        $this->setPrivateProperty($instance, 'createdAt', new \DateTimeImmutable($data->created_at));
        $this->setPrivateProperty($instance, 'expiresAt', new \DateTimeImmutable($data->expires_at));
        $this->setPrivateProperty($instance, 'updatedAt', $data->updated_at ? new \DateTimeImmutable($data->updated_at) : null);
        $this->setPrivateProperty($instance, 'verifiedAt', $data->verified_at ? new \DateTimeImmutable($data->verified_at) : null);

        return $instance;
    }

    private function setPrivateProperty(object $instance, string $property, mixed $value): void
    {
        $reflection = new \ReflectionClass($instance);
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);
        $prop->setValue($instance, $value);
    }
}
