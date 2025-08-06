<?php

declare(strict_types=1);

namespace App\Domain\Users\Application\Services;

use App\Domain\Users\Domain\Entities\User;
use App\Domain\Users\Domain\Events\UserCreated;
use App\Domain\Users\Domain\Events\UserUpdated;
use App\Domain\Users\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Users\Domain\ValueObjects\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {
    }

    /**
     * Получение пользователя по ID
     */
    public function getUserById(int $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    /**
     * Получение пользователя по email
     */
    public function getUserByEmail(string $email): ?User
    {
        return $this->userRepository->findByEmail($email);
    }

    /**
     * Создание нового пользователя
     */
    public function createUser(
        string $name,
        string $email,
        string $password,
        UserRole $role = UserRole::CUSTOMER
    ): User {
        // Проверка на существование пользователя с таким email
        if ($this->userRepository->existsByEmail($email)) {
            throw new \InvalidArgumentException('Пользователь с таким email уже существует');
        }

        $user = new User(
            id: 0, // ID будет присвоен при сохранении
            name: $name,
            email: $email,
            role: $role,
            createdAt: new \DateTime(),
            updatedAt: new \DateTime()
        );

        $createdUser = $this->userRepository->create($user);

        // Отправляем событие о создании пользователя
        Event::dispatch(new UserCreated(
            userId: $createdUser->getId(),
            name: $createdUser->getName(),
            email: $createdUser->getEmail(),
            role: $createdUser->getRole()->value,
            createdAt: $createdUser->getCreatedAt()
        ));

        return $createdUser;
    }

    /**
     * Обновление пользователя
     */
    public function updateUser(
        int $id,
        ?string $name = null,
        ?string $email = null,
        ?UserRole $role = null
    ): ?User {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            return null;
        }

        $previousValues = [
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()->value,
        ];

        if ($name !== null && $name !== $user->getName()) {
            $user->changeName($name);
        }

        if ($email !== null && $email !== $user->getEmail()) {
            // Проверка на существование пользователя с новым email
            if ($this->userRepository->existsByEmail($email)) {
                throw new \InvalidArgumentException('Пользователь с таким email уже существует');
            }
            $user->changeEmail($email);
        }

        if ($role !== null && $role !== $user->getRole()) {
            $user->changeRole($role);
        }

        $updatedUser = $this->userRepository->update($user);

        // Отправляем событие об обновлении пользователя
        Event::dispatch(new UserUpdated(
            userId: $updatedUser->getId(),
            name: $updatedUser->getName(),
            email: $updatedUser->getEmail(),
            role: $updatedUser->getRole()->value,
            previousValues: $previousValues,
            updatedAt: $updatedUser->getUpdatedAt()
        ));

        return $updatedUser;
    }

    /**
     * Удаление пользователя
     */
    public function deleteUser(int $id): bool
    {
        return $this->userRepository->delete($id);
    }

    /**
     * Получение всех пользователей с пагинацией
     */
    public function getAllUsers(int $page = 1, int $perPage = 15): array
    {
        return $this->userRepository->getAll($page, $perPage);
    }

    /**
     * Получение пользователей по роли
     */
    public function getUsersByRole(UserRole $role): Collection
    {
        return $this->userRepository->findByRole($role);
    }

    /**
     * Поиск пользователей
     */
    public function searchUsers(string $query): Collection
    {
        return $this->userRepository->search($query);
    }

    /**
     * Получение статистики пользователей
     */
    public function getUserStatistics(): array
    {
        return [
            'total' => $this->userRepository->countByRole(UserRole::ADMIN) +
                      $this->userRepository->countByRole(UserRole::MANAGER) +
                      $this->userRepository->countByRole(UserRole::CUSTOMER),
            'admins' => $this->userRepository->countByRole(UserRole::ADMIN),
            'managers' => $this->userRepository->countByRole(UserRole::MANAGER),
            'customers' => $this->userRepository->countByRole(UserRole::CUSTOMER),
            'recent' => $this->userRepository->getRecentlyRegistered(5),
        ];
    }

    /**
     * Верификация email пользователя
     */
    public function verifyUserEmail(int $id): ?User
    {
        $user = $this->userRepository->findById($id);
        if (!$user) {
            return null;
        }

        $user->markEmailAsVerified();
        return $this->userRepository->update($user);
    }
}
