<?php

namespace App\Http\Traits;

use Illuminate\Http\JsonResponse;

trait ChecksStaffRole
{
    /**
     * Проверяет, имеет ли пользователь права персонала
     */
    protected function checkStaffRole(): ?JsonResponse
    {
        if (!request()->user() || !request()->user()->isStaff()) {
            return response()->json([
                'success' => false,
                'message' => 'Недостаточно прав для выполнения операции',
            ], 403);
        }
        
        return null;
    }
    
    /**
     * Проверяет, имеет ли пользователь указанную роль
     */
    protected function checkRole(string $role): ?JsonResponse
    {
        if (!request()->user() || request()->user()->role !== $role) {
            return response()->json([
                'success' => false,
                'message' => 'Недостаточно прав для выполнения операции',
            ], 403);
        }
        
        return null;
    }
    
    /**
     * Проверяет, имеет ли пользователь одну из указанных ролей
     */
    protected function checkRoles(array $roles): ?JsonResponse
    {
        if (!request()->user() || !in_array(request()->user()->role, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'Недостаточно прав для выполнения операции',
            ], 403);
        }
        
        return null;
    }
}
