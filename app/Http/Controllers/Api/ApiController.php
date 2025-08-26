<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ApiController extends Controller
{
    /**
     * Возвращает успешный ответ
     */
    protected function successResponse(mixed $data = null, int $statusCode = Response::HTTP_OK): JsonResponse
    {
        $response = ['success' => true];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        return response()->json($response, $statusCode);
    }
    
    /**
     * Возвращает ответ о создании ресурса
     */
    protected function createdResponse(mixed $data = null): JsonResponse
    {
        return $this->successResponse($data, Response::HTTP_CREATED);
    }
    
    /**
     * Возвращает пустой успешный ответ
     */
    protected function noContentResponse(): JsonResponse
    {
        return response()->json([
            'success' => true,
        ], Response::HTTP_NO_CONTENT);
    }
    
    /**
     * Возвращает ответ об успешном обновлении
     */
    protected function updatedResponse(mixed $data = null): JsonResponse
    {
        return $this->successResponse($data, Response::HTTP_OK);
    }
    
    /**
     * Возвращает ответ об успешном удалении
     */
    protected function deletedResponse(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Ресурс успешно удален'
        ], Response::HTTP_OK);
    }
    
    /**
     * Возвращает ответ об ошибке
     */
    protected function errorResponse(string $message, int $statusCode = Response::HTTP_BAD_REQUEST, array $errors = []): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        
        return response()->json($response, $statusCode);
    }
    
    /**
     * Возвращает ответ о том, что ресурс не найден
     */
    protected function notFoundResponse(string $message = 'Ресурс не найден'): JsonResponse
    {
        return $this->errorResponse($message, Response::HTTP_NOT_FOUND);
    }
    
    /**
     * Возвращает ответ об ошибке валидации
     */
    protected function validationErrorResponse(array $errors, string $message = 'Ошибка валидации'): JsonResponse
    {
        return $this->errorResponse($message, Response::HTTP_UNPROCESSABLE_ENTITY, $errors);
    }
    
    /**
     * Возвращает ответ об отсутствии прав доступа
     */
    protected function forbiddenResponse(string $message = 'Недостаточно прав для выполнения операции'): JsonResponse
    {
        return $this->errorResponse($message, Response::HTTP_FORBIDDEN);
    }
    
    /**
     * Возвращает ответ о необходимости авторизации
     */
    protected function unauthorizedResponse(string $message = 'Необходима авторизация'): JsonResponse
    {
        return $this->errorResponse($message, Response::HTTP_UNAUTHORIZED);
    }
    
    /**
     * Возвращает ответ о превышении лимита запросов
     */
    protected function tooManyRequestsResponse(string $message = 'Превышен лимит запросов'): JsonResponse
    {
        return $this->errorResponse($message, Response::HTTP_TOO_MANY_REQUESTS);
    }
    
    /**
     * Возвращает ответ с пагинацией
     */
    protected function paginatedResponse($data, array $pagination): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => $pagination
        ]);
    }
}
