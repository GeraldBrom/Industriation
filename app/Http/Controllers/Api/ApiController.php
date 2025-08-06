<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ApiController extends Controller
{
    /**
     * Возвращает успешный ответ
     */
    protected function successResponse(mixed $data, int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $statusCode);
    }
    
    /**
     * Возвращает ответ о создании ресурса
     */
    protected function createdResponse(mixed $data): JsonResponse
    {
        return $this->successResponse($data, 201);
    }
    
    /**
     * Возвращает пустой успешный ответ
     */
    protected function noContentResponse(): JsonResponse
    {
        return response()->json([
            'success' => true,
        ], 204);
    }
    
    /**
     * Возвращает ответ об ошибке
     */
    protected function errorResponse(string $message, int $statusCode): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $statusCode);
    }
    
    /**
     * Возвращает ответ о том, что ресурс не найден
     */
    protected function notFoundResponse(string $message = 'Ресурс не найден'): JsonResponse
    {
        return $this->errorResponse($message, 404);
    }
    
    /**
     * Возвращает ответ об ошибке валидации
     */
    protected function validationErrorResponse(array $errors): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Ошибка валидации',
            'errors' => $errors,
        ], 422);
    }
}
