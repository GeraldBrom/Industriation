<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Auth\Domain\Repositories\SmsVerificationRepositoryInterface;
use App\Domain\Auth\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Domain\Services\SmsServiceInterface;
use App\Domain\Auth\Infrastructure\Repositories\EloquentSmsVerificationRepository;
use App\Domain\Auth\Infrastructure\Repositories\EloquentUserRepository;
use App\Domain\Auth\Infrastructure\Services\SsmsSuSmsService;
use Illuminate\Support\ServiceProvider;

class AuthDomainServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Регистрация репозиториев
        $this->app->bind(
            SmsVerificationRepositoryInterface::class,
            EloquentSmsVerificationRepository::class
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class
        );

        // Регистрация сервисов
        $this->app->bind(
            SmsServiceInterface::class,
            SsmsSuSmsService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
