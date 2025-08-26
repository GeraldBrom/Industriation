<?php

declare(strict_types=1);

namespace App\Domain\Users\Presentation\Controllers;

use App\Domain\Users\Application\Services\UserService;
use App\Domain\Users\Domain\ValueObjects\UserRole;
use App\Domain\Users\Presentation\Requests\UserCreateRequest;
use App\Domain\Users\Presentation\Requests\UserUpdateRequest;
use App\Domain\Users\Presentation\Resources\UserResource;
use App\Http\Controllers\Api\BaseController;
use App\Infrastructure\Auth\Services\AuthorizationService;
use App\Infrastructure\Cache\Services\CacheInvalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends BaseController
{
    public function __construct(
        private UserService $userService,
        Request $request,
        AuthorizationService $authorizationService,
        CacheInvalidationService $cacheInvalidationService
    ) {
        parent::__construct($request, $authorizationService, $cacheInvalidationService);
    }

    /**
     * Получение списка пользователей
     */
    public function index(Request $request): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        $page = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 15);

        $result = $this->userService->getAllUsers($page, $perPage);

        return $this->successResponse([
            'users' => UserResource::collection($result['data']),
            'pagination' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]
        ]);
    }

    /**
     * Получение пользователя по ID
     */
    public function show(int $id): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        $user = $this->userService->getUserById($id);

        if (!$user) {
            return $this->notFoundResponse('Пользователь не найден');
        }

        return $this->successResponse(new UserResource($user));
    }

    /**
     * Создание нового пользователя
     */
    public function store(UserCreateRequest $request): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkRole('admin')) {
            return $accessResponse;
        }

        try {
            $user = $this->userService->createUser(
                name: $request->name,
                email: $request->email,
                password: $request->password,
                role: UserRole::from($request->role)
            );

            $this->clearCacheAfterSuccessfulMutation('users', $user->getId());

            return $this->createdResponse(new UserResource($user));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Обновление пользователя
     */
    public function update(UserUpdateRequest $request, int $id): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkRole('admin')) {
            return $accessResponse;
        }

        try {
            $user = $this->userService->updateUser(
                id: $id,
                name: $request->name,
                email: $request->email,
                role: $request->role ? UserRole::from($request->role) : null
            );

            if (!$user) {
                return $this->notFoundResponse('Пользователь не найден');
            }

            $this->clearCacheAfterSuccessfulMutation('users', $user->getId());

            return $this->successResponse(new UserResource($user));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    /**
     * Удаление пользователя
     */
    public function destroy(int $id): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkRole('admin')) {
            return $accessResponse;
        }

        $deleted = $this->userService->deleteUser($id);

        if (!$deleted) {
            return $this->notFoundResponse('Пользователь не найден');
        }

        $this->clearCacheAfterSuccessfulMutation('users', $id);

        return $this->noContentResponse();
    }

    /**
     * Поиск пользователей
     */
    public function search(Request $request): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        $query = $request->get('query');
        if (!$query) {
            return $this->errorResponse('Параметр query обязателен', 422);
        }

        $users = $this->userService->searchUsers($query);

        return $this->successResponse(UserResource::collection($users));
    }

    /**
     * Получение пользователей по роли
     */
    public function getByRole(string $role): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        try {
            $userRole = UserRole::from($role);
            $users = $this->userService->getUsersByRole($userRole);

            return $this->successResponse(UserResource::collection($users));
        } catch (\ValueError $e) {
            return $this->errorResponse('Неверная роль пользователя', 422);
        }
    }

    /**
     * Получение статистики пользователей
     */
    public function statistics(): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        $statistics = $this->userService->getUserStatistics();

        return $this->successResponse([
            'total_users' => $statistics['total'],
            'by_role' => [
                'admins' => $statistics['admins'],
                'managers' => $statistics['managers'],
                'customers' => $statistics['customers'],
            ],
            'recent_registrations' => UserResource::collection($statistics['recent'])
        ]);
    }

    /**
     * Верификация email пользователя
     */
    public function verifyEmail(int $id): JsonResponse
    {
        // Проверяем права доступа
        if ($accessResponse = $this->checkStaffRole()) {
            return $accessResponse;
        }

        $user = $this->userService->verifyUserEmail($id);

        if (!$user) {
            return $this->notFoundResponse('Пользователь не найден');
        }

        $this->clearCacheAfterSuccessfulMutation('users', $user->getId());

        return $this->successResponse(new UserResource($user));
    }
}
