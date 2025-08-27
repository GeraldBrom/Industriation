<?php

declare(strict_types=1);

namespace App\Domain\Auth\Application\Services;

use App\Domain\Auth\Domain\Entities\SmsVerification;
use App\Domain\Auth\Domain\Repositories\SmsVerificationRepositoryInterface;
use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Domain\Auth\Domain\ValueObjects\PhoneNumber;
use App\Domain\Auth\Domain\ValueObjects\SessionId;
use App\Domain\Auth\Domain\ValueObjects\SmsCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SmsAuthService
{
    public function __construct(
        private SmsVerificationRepositoryInterface $repository,
        private SmsServiceInterface $smsService
    ) {}

    /**
     * Отправить SMS код для авторизации
     */
    public function sendVerificationCode(string $phoneNumber, string $sessionId): array
    {
        try {
            $phone = new PhoneNumber($phoneNumber);
            $session = new SessionId($sessionId);

            // Проверяем лимиты
            $this->checkRateLimits($phone, $session);

            // Деактивируем предыдущие коды для этого номера
            $this->repository->deactivatePreviousForPhone($phone);

            // Создаем новую верификацию
            $code = new SmsCode;
            $verification = new SmsVerification(
                0, // ID будет присвоен при сохранении
                $phone,
                $code,
                $session
            );

            // Сохраняем верификацию
            $verification = $this->repository->save($verification);

            // Отправляем SMS
            $smsSent = $this->smsService->sendSms($phone, $code->getValue());

            if (! $smsSent) {
                Log::error('SMS service returned false', [
                    'phone' => $phone->getMasked(),
                    'verification_id' => $verification->getId(),
                ]);
                throw new \Exception('Не удалось отправить SMS через провайдера');
            }

            Log::info('SMS verification code sent', [
                'phone' => $phone->getMasked(),
                'session_id' => $sessionId,
                'verification_id' => $verification->getId(),
            ]);

            return [
                'success' => true,
                'message' => 'Код отправлен на номер '.$phone->getMasked(),
                'verification_id' => $verification->getId(),
                'expires_in' => 600, // 10 минут
            ];

        } catch (\Exception $e) {
            Log::error('Failed to send verification code', [
                'phone' => $phoneNumber,
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Проверить код и авторизовать пользователя
     */
    public function verifyCodeAndAuthenticate(string $phoneNumber, string $code, string $sessionId): array
    {
        try {
            $phone = new PhoneNumber($phoneNumber);
            $session = new SessionId($sessionId);

            // Находим верификацию
            $verification = $this->repository->findByPhoneAndCode($phone, $code);

            if (! $verification) {
                return [
                    'success' => false,
                    'message' => 'Неверный код или код истек',
                ];
            }

            // Проверяем, что верификация принадлежит текущей сессии
            if (! $verification->getSessionId()->equals($session)) {
                return [
                    'success' => false,
                    'message' => 'Неверная сессия',
                ];
            }

            // Проверяем код
            if (! $verification->verify($code)) {
                $this->repository->save($verification);

                return [
                    'success' => false,
                    'message' => 'Неверный код. Осталось попыток: '.$verification->getAttemptsLeft(),
                ];
            }

            // Сохраняем изменения верификации
            $this->repository->save($verification);

            // Авторизуем пользователя
            return DB::transaction(function () use ($phone) {
                $user = $this->findOrCreateUser($phone);
                $token = $user->createToken('sms-auth-token')->plainTextToken;

                Log::info('User authenticated via SMS', [
                    'user_id' => $user->id,
                    'phone' => $phone->getMasked(),
                ]);

                return [
                    'success' => true,
                    'message' => 'Успешная авторизация',
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $phone->getFormatted(),
                        'role' => $user->role,
                    ],
                    'token' => $token,
                ];
            });

        } catch (\Exception $e) {
            Log::error('Failed to verify code', [
                'phone' => $phoneNumber,
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Произошла ошибка при проверке кода',
            ];
        }
    }

    /**
     * Проверить код без авторизации (только подтверждение номера)
     */
    public function verifyCodeOnly(string $phoneNumber, string $code, string $sessionId): array
    {
        try {
            $phone = new PhoneNumber($phoneNumber);
            $session = new SessionId($sessionId);

            // Находим верификацию
            $verification = $this->repository->findByPhoneAndCode($phone, $code);

            if (! $verification) {
                return [
                    'success' => false,
                    'message' => 'Неверный код или код истек',
                ];
            }

            // Проверяем, что верификация принадлежит текущей сессии
            if (! $verification->getSessionId()->equals($session)) {
                return [
                    'success' => false,
                    'message' => 'Неверная сессия',
                ];
            }

            // Проверяем код
            if (! $verification->verify($code)) {
                $this->repository->save($verification);

                return [
                    'success' => false,
                    'message' => 'Неверный код. Осталось попыток: '.$verification->getAttemptsLeft(),
                ];
            }

            // Сохраняем изменения верификации
            $this->repository->save($verification);

            Log::info('Phone verified without authentication', [
                'phone' => $phone->getMasked(),
            ]);

            return [
                'success' => true,
                'message' => 'Номер телефона подтвержден',
                'phone' => $phone->getFormatted(),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to verify phone only', [
                'phone' => $phoneNumber,
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Произошла ошибка при проверке кода',
            ];
        }
    }

    /**
     * Найти или создать пользователя по номеру телефона
     */
    private function findOrCreateUser(PhoneNumber $phone): User
    {
        // Ищем пользователя по номеру телефона (если такое поле есть)
        // или создаем нового с временным email
        $user = User::where('phone', $phone->getValue())->first();

        if (! $user) {
            // Создаем нового пользователя
            $user = User::create([
                'name' => 'user_'.$phone->getValue(),
                'email' => null,
                'phone' => $phone->getValue(),
                'password' => bcrypt(\Illuminate\Support\Str::random(32)), // Случайный пароль
                'role' => 'customer',
                'phone_verified_at' => now(),
            ]);
        } else {
            // Обновляем время верификации телефона
            $user->update(['phone_verified_at' => now()]);
        }

        return $user;
    }

    /**
     * Проверить лимиты запросов
     */
    private function checkRateLimits(PhoneNumber $phone, SessionId $session): void
    {
        $oneHourAgo = new \DateTimeImmutable('-1 hour');

        $phoneRequests = $this->repository->countByPhoneInPeriod($phone, $oneHourAgo);
        if ($phoneRequests >= config('services.ssms_su.phone_limit_per_hour')) {
            throw new \Exception('Превышен лимит запросов для этого номера. Попробуйте через час.');
        }

        $sessionRequests = $this->repository->countBySessionInPeriod($session, $oneHourAgo);
        if ($sessionRequests >= config('services.ssms_su.session_limit_per_hour')) {
            throw new \Exception('Превышен лимит запросов для этой сессии. Попробуйте через час.');
        }
    }

    /**
     * Очистить истекшие верификации
     */
    public function cleanupExpiredVerifications(): int
    {
        return $this->repository->deleteExpired();
    }
}
