<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Users\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Users\Infrastructure\Repositories\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

class UsersDomainServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов в контейнере
     */
    public function register(): void
    {
        // Регистрируем репозитории
        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class
        );
    }

    /**
     * Загрузка сервисов
     */
    public function boot(): void
    {
        //
    }
}
