<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Infrastructure\Auth\Services\AuthorizationService;
use App\Infrastructure\Cache\Services\CacheInvalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BaseController extends ApiController
{
    protected AuthorizationService $authorizationService;
    protected CacheInvalidationService $cacheInvalidationService;

    /**
     * Проверка прав персонала для операций создания, обновления и удаления
     */
    public function __construct(
        protected Request $request,
        AuthorizationService $authorizationService,
        CacheInvalidationService $cacheInvalidationService
    ) {
        $this->authorizationService = $authorizationService;
        $this->cacheInvalidationService = $cacheInvalidationService;
    }
    
    /**
     * Проверка прав доступа для операций мутации данных
     */
    protected function checkMutationAccess(): ?JsonResponse
    {
        return $this->authorizationService->checkMutationAccess(
            $this->request->user(),
            $this->request->method()
        );
    }
    
    /**
     * Проверка прав персонала
     */
    protected function checkStaffRole(): ?JsonResponse
    {
        return $this->authorizationService->checkStaffRole($this->request->user());
    }
    
    /**
     * Проверка конкретной роли
     */
    protected function checkRole(string $role): ?JsonResponse
    {
        return $this->authorizationService->checkRole($this->request->user(), $role);
    }
    
    /**
     * Проверка одной из ролей
     */
    protected function checkRoles(array $roles): ?JsonResponse
    {
        return $this->authorizationService->checkRoles($this->request->user(), $roles);
    }
    
    /**
     * Проверка разрешения
     */
    protected function checkPermission(string $permission): ?JsonResponse
    {
        return $this->authorizationService->checkPermission($this->request->user(), $permission);
    }
    
    /**
     * Очищает кэш после успешной операции изменения данных
     */
    protected function invalidateCacheAfterMutation(string $type, ?int $id = null): void
    {
        $this->cacheInvalidationService->invalidateAfterMutation($type, $id);
    }
    
    /**
     * Очищает кэш товаров
     */
    protected function invalidateProductsCache(?int $productId = null): void
    {
        $this->cacheInvalidationService->invalidateProductsCache($productId);
    }
    
    /**
     * Очищает кэш категорий
     */
    protected function invalidateCategoriesCache(?int $categoryId = null): void
    {
        $this->cacheInvalidationService->invalidateCategoriesCache($categoryId);
    }
    
    /**
     * Очищает кэш заказов
     */
    protected function invalidateOrdersCache(?int $orderId = null): void
    {
        $this->cacheInvalidationService->invalidateOrdersCache($orderId);
    }
    
    /**
     * Очищает кэш корзины
     */
    protected function invalidateCartCache(?int $userId = null): void
    {
        $this->cacheInvalidationService->invalidateCartCache($userId);
    }
}
