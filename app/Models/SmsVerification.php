<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsVerification extends Model
{
    protected $table = 'sms_verifications';
    
    protected $fillable = [
        'phone_number',
        'code',
        'session_id',
        'status',
        'attempt_count',
        'verified_at',
        'expires_at'
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Константы статусов
    const STATUS_PENDING = 'pending';
    const STATUS_VERIFIED = 'verified';
    const STATUS_EXPIRED = 'expired';
    const STATUS_FAILED = 'failed';

    /**
     * Проверить, истек ли код
     */
    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }

    /**
     * Проверить, активен ли код
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_PENDING && !$this->isExpired();
    }

    /**
     * Получить маскированный номер телефона
     */
    public function getMaskedPhone(): string
    {
        $phone = $this->phone_number;
        if (strlen($phone) >= 4) {
            return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
        }
        return $phone;
    }
}
