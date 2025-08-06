<?php

declare(strict_types=1);

namespace App\Domain\Users\Infrastructure\Repositories;

use App\Domain\Users\Domain\Entities\User;
use App\Domain\Users\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Users\Domain\ValueObjects\UserRole;
use App\Models\User as EloquentUser;
use Illuminate\Support\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        $eloquentUser = EloquentUser::find($id);
        
        return $eloquentUser ? $this->mapToDomainModel($eloquentUser) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $eloquentUser = EloquentUser::where('email', $email)->first();
        
        return $eloquentUser ? $this->mapToDomainModel($eloquentUser) : null;
    }

    public function create(User $user): User
    {
        $eloquentUser = EloquentUser::create([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()->value,
            'email_verified_at' => $user->getEmailVerifiedAt(),
        ]);

        return $this->mapToDomainModel($eloquentUser);
    }

    public function update(User $user): User
    {
        $eloquentUser = EloquentUser::find($user->getId());
        
        if (!$eloquentUser) {
            throw new \InvalidArgumentException("Пользователь с ID {$user->getId()} не найден");
        }

        $eloquentUser->update([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()->value,
            'email_verified_at' => $user->getEmailVerifiedAt(),
        ]);

        return $this->mapToDomainModel($eloquentUser->fresh());
    }

    public function delete(int $id): bool
    {
        $eloquentUser = EloquentUser::find($id);
        
        if (!$eloquentUser) {
            return false;
        }

        return $eloquentUser->delete();
    }

    public function getAll(int $page = 1, int $perPage = 15): array
    {
        $users = EloquentUser::orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => $users->getCollection()->map(fn($user) => $this->mapToDomainModel($user)),
            'total' => $users->total(),
            'per_page' => $users->perPage(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
        ];
    }

    public function findByRole(UserRole $role): Collection
    {
        $eloquentUsers = EloquentUser::where('role', $role->value)
            ->orderBy('created_at', 'desc')
            ->get();

        return $eloquentUsers->map(fn($user) => $this->mapToDomainModel($user));
    }

    public function search(string $query): Collection
    {
        $eloquentUsers = EloquentUser::where(function ($queryBuilder) use ($query) {
            $queryBuilder->where('name', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%");
        })
        ->orderBy('created_at', 'desc')
        ->get();

        return $eloquentUsers->map(fn($user) => $this->mapToDomainModel($user));
    }

    public function existsByEmail(string $email): bool
    {
        return EloquentUser::where('email', $email)->exists();
    }

    public function countByRole(UserRole $role): int
    {
        return EloquentUser::where('role', $role->value)->count();
    }

    public function getRecentlyRegistered(int $limit = 10): Collection
    {
        $eloquentUsers = EloquentUser::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return $eloquentUsers->map(fn($user) => $this->mapToDomainModel($user));
    }

    /**
     * Преобразование Eloquent модели в доменную сущность
     */
    private function mapToDomainModel(EloquentUser $eloquentUser): User
    {
        return new User(
            id: $eloquentUser->id,
            name: $eloquentUser->name,
            email: $eloquentUser->email,
            role: UserRole::from($eloquentUser->role),
            emailVerifiedAt: $eloquentUser->email_verified_at ? new \DateTime($eloquentUser->email_verified_at) : null,
            createdAt: $eloquentUser->created_at ? new \DateTime($eloquentUser->created_at) : null,
            updatedAt: $eloquentUser->updated_at ? new \DateTime($eloquentUser->updated_at) : null
        );
    }
}
