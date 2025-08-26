<?php

namespace App\Http\Controllers\Api;

use App\Domain\Auth\Application\Services\TokenAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AuthController extends ApiController
{
    public function __construct(
        private TokenAuthService $tokenAuthService
    ) {}

    /**
     * Регистрация нового пользователя
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'sometimes|in:admin,manager,customer'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $result = $this->tokenAuthService->register($request->all());

        return $this->createdResponse($result);
    }

    /**
     * Вход пользователя
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $result = $this->tokenAuthService->login($request->email, $request->password);

        if (!$result['success']) {
            return $this->errorResponse($result['message'], 401);
        }

        return $this->successResponse($result);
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
