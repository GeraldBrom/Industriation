<?php

declare(strict_types=1);

namespace App\Domain\Auth\Presentation\Controllers;

use App\Domain\Auth\Application\Services\SmsAuthService;
use App\Domain\Auth\Presentation\Requests\SendSmsRequest;
use App\Domain\Auth\Presentation\Requests\VerifySmsRequest;
use App\Http\Controllers\Api\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class SmsAuthController extends ApiController
{
    public function __construct(
        private SmsAuthService $smsAuthService
    ) {}

    /**
     * Отправить SMS код для авторизации
     */
    public function sendCode(SendSmsRequest $request): JsonResponse
    {
        // Проверяем rate limiting
        $key = 'sms-send:'.$request->ip().':'.$request->input('phone');

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->errorResponse(
                "Слишком много попыток. Попробуйте через {$seconds} секунд.",
                Response::HTTP_TOO_MANY_REQUESTS
            );
        }

        RateLimiter::hit($key, 300); // 5 минут блокировка

        $result = $this->smsAuthService->sendVerificationCode(
            $request->input('phone'),
            $request->input('session_id')
        );

        if (! $result['success']) {
            return $this->errorResponse($result['message'], Response::HTTP_BAD_REQUEST);
        }

        return $this->successResponse([
            'message' => $result['message'],
            'verification_id' => $result['verification_id'],
            'expires_in' => $result['expires_in'],
        ]);
    }

    /**
     * Проверить SMS код и авторизовать пользователя
     */
    public function verifyCode(VerifySmsRequest $request): JsonResponse
    {
        // Проверяем rate limiting для проверки кодов
        $key = 'sms-verify:'.$request->ip().':'.$request->input('phone');

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->errorResponse(
                "Слишком много попыток проверки. Попробуйте через {$seconds} секунд.",
                Response::HTTP_TOO_MANY_REQUESTS
            );
        }

        RateLimiter::hit($key, 60); // 1 минута блокировка

        $result = $this->smsAuthService->verifyCodeAndAuthenticate(
            $request->input('phone'),
            $request->input('code'),
            $request->input('session_id')
        );

        if (! $result['success']) {
            return $this->errorResponse($result['message'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($result['token'])) {
            $response = $this->successResponse($result);
            $cookie = cookie('auth_token', $result['token'], 60 * 24 * 30, '/', null, false, false, false, 'Lax');
            
            return $response->withCookie($cookie);
        }

        return $this->successResponse($result);
    }

    /**
     * Проверить SMS код без авторизации (только подтверждение номера)
     */
    public function verifyPhone(VerifySmsRequest $request): JsonResponse
    {
        // Проверяем rate limiting для проверки кодов
        $key = 'sms-verify-phone:'.$request->ip().':'.$request->input('phone');

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->errorResponse(
                "Слишком много попыток проверки. Попробуйте через {$seconds} секунд.",
                Response::HTTP_TOO_MANY_REQUESTS
            );
        }

        RateLimiter::hit($key, 60); // 1 минута блокировка

        $result = $this->smsAuthService->verifyCodeOnly(
            $request->input('phone'),
            $request->input('code'),
            $request->input('session_id')
        );

        if (! $result['success']) {
            return $this->errorResponse($result['message'], Response::HTTP_BAD_REQUEST);
        }

        return $this->successResponse($result);
    }

    /**
     * Получить информацию о пользователе (только для авторизованных через SMS)
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return $this->errorResponse('Пользователь не авторизован', Response::HTTP_UNAUTHORIZED);
        }

        return $this->successResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'phone_verified_at' => $user->phone_verified_at,
            'created_at' => $user->created_at,
        ]);
    }

    /**
     * Получить конфигурацию SMS авторизации
     */
    public function getConfig(): JsonResponse
    {
        return $this->successResponse([
            'code_length' => config('services.ssms_su.code_length', 6),
        ]);
    }

    /**
     * Выход из системы
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return $this->errorResponse('Пользователь не авторизован', Response::HTTP_UNAUTHORIZED);
        }

        $user->currentAccessToken()->delete();

        $response = $this->successResponse([
            'message' => 'Успешный выход из системы',
        ]);

        // Очищаем cookie с токеном
        $cookie = cookie('auth_token', '', -1, '/', null, false, false, false, 'Lax');
        
        return $response->withCookie($cookie);
    }
}
