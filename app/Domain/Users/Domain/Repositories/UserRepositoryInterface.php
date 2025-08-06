<?php

declare(strict_types=1);

namespace App\Domain\Users\Domain\Repositories;

use App\Domain\Users\Domain\Entities\User;
use App\Domain\Users\Domain\ValueObjects\UserRole;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /**
     * Получение пользователя по ID
     */
    public function findById(int $id): ?User;

    /**
     * Получение пользователя по email
     */
    public function findByEmail(string $email): ?User;

    /**
     * Создание нового пользователя
     */
    public function create(User $user): User;

    /**
     * Обновление пользователя
     */
    public function update(User $user): User;

    /**
     * Удаление пользователя
     */
    public function delete(int $id): bool;

    /**
     * Получение всех пользователей с пагинацией
     */
    public function getAll(int $page = 1, int $perPage = 15): array;

    /**
     * Получение пользователей по роли
     */
    public function findByRole(UserRole $role): Collection;

    /**
     * Поиск пользователей по имени или email
     */
    public function search(string $query): Collection;

    /**
     * Проверка существования пользователя с email
     */
    public function existsByEmail(string $email): bool;

    /**
     * Получение количества пользователей по роли
     */
    public function countByRole(UserRole $role): int;

    /**
     * Получение недавно зарегистрированных пользователей
     */
    public function getRecentlyRegistered(int $limit = 10): Collection;
}
