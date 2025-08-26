<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\Repositories;

use App\Domain\Auth\Domain\ValueObjects\Email;
use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * Найти пользователя по email
     */
    public function findByEmail(Email $email): ?User;

    /**
     * Проверить существование пользователя с email
     */
    public function existsByEmail(Email $email): bool;

    /**
     * Создать нового пользователя
     */
    public function create(array $userData): User;

    /**
     * Найти пользователя по ID
     */
    public function findById(int $id): ?User;

    /**
     * Обновить пользователя
     */
    public function update(User $user, array $data): User;

    /**
     * Удалить пользователя
     */
    public function delete(User $user): bool;

    /**
     * Получить всех пользователей с определенной ролью
     */
    public function getByRole(string $role): array;

    /**
     * Подсчитать количество пользователей
     */
    public function count(): int;
}
