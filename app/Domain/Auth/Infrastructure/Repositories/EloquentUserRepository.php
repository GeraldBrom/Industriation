<?php

declare(strict_types=1);

namespace App\Domain\Auth\Infrastructure\Repositories;

use App\Domain\Auth\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Domain\ValueObjects\Email;
use App\Models\User;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User
    {
        return User::where('email', $email->getValue())->first();
    }

    public function existsByEmail(Email $email): bool
    {
        return User::where('email', $email->getValue())->exists();
    }

    public function create(array $userData): User
    {
        return User::create($userData);
    }

    public function findById(int $id): ?User
    {
        return User::find($id);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh();
    }

    public function delete(User $user): bool
    {
        return $user->delete();
    }

    public function getByRole(string $role): array
    {
        return User::where('role', $role)->get()->toArray();
    }

    public function count(): int
    {
        return User::count();
    }
}
