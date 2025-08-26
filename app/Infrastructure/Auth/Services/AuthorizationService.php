<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\Services;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthorizationService
{
    /**
     * Проверяет, имеет ли пользователь права персонала
     */
    public function checkStaffRole(?User $user): ?JsonResponse
    {
        if (!$user || !$user->isStaff()) {
            return $this->createUnauthorizedResponse();
        }
        
        return null;
    }
    
    /**
     * Проверяет, имеет ли пользователь указанную роль
     */
    public function checkRole(?User $user, string $role): ?JsonResponse
    {
        if (!$user || $user->role !== $role) {
            return $this->createUnauthorizedResponse();
        }
        
        return null;
    }
    
    /**
     * Проверяет, имеет ли пользователь одну из указанных ролей
     */
    public function checkRoles(?User $user, array $roles): ?JsonResponse
    {
        if (!$user || !in_array($user->role, $roles)) {
            return $this->createUnauthorizedResponse();
        }
        
        return null;
    }
    
    /**
     * Проверяет, имеет ли пользователь указанное разрешение
     */
    public function checkPermission(?User $user, string $permission): ?JsonResponse
    {
        if (!$user) {
            return $this->createUnauthorizedResponse();
        }
        
        // Используем логику из UserRole enum
        $userRole = \App\Domain\Users\Domain\ValueObjects\UserRole::from($user->role);
        
        if (!$userRole->hasPermission($permission)) {
            return $this->createUnauthorizedResponse();
        }
        
        return null;
    }
    
    /**
     * Проверяет права доступа для операций мутации данных
     */
    public function checkMutationAccess(?User $user, string $method): ?JsonResponse
    {
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return null; // Для GET запросов проверка не нужна
        }
        
        return $this->checkStaffRole($user);
    }
    
    /**
     * Создает стандартный ответ об отсутствии прав доступа
     */
    private function createUnauthorizedResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Недостаточно прав для выполнения операции',
        ], Response::HTTP_FORBIDDEN);
    }
}
