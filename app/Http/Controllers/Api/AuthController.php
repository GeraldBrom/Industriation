<?php

namespace App\Http\Controllers\Api;

use App\Domain\Auth\Application\Services\TokenAuthService;
use App\Domain\Auth\Presentation\Requests\LoginRequest;
use App\Domain\Auth\Presentation\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AuthController extends ApiController
{
    public function __construct(
        private TokenAuthService $tokenAuthService
    ) {}

    /**
     * Регистрация нового пользователя
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->tokenAuthService->register($request->getValidatedData());
            return $this->createdResponse($result);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Вход пользователя
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->tokenAuthService->login(
                $request->getEmail(), 
                $request->getPassword()
            );

            if (!$result['success']) {
                return $this->errorResponse($result['message'], 401);
            }

            return $this->successResponse($result);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Получение информации о текущем пользователе
     */
    public function me(Request $request): JsonResponse
    {
        $userData = $this->tokenAuthService->getCurrentUser($request->user());

        return $this->successResponse($userData);
    }

    /**
     * Выход пользователя
     */
    public function logout(Request $request): JsonResponse
    {
        $result = $this->tokenAuthService->logout($request->user());

        return $this->successResponse($result);
    }

    /**
     * Выход из всех устройств
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $result = $this->tokenAuthService->logoutAll($request->user());

        return $this->successResponse($result);
    }
}
