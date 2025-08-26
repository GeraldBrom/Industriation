<?php

declare(strict_types=1);

namespace App\Providers;

// use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
// use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use Illuminate\Support\ServiceProvider;

class ProductsDomainServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Регистрация репозиториев
        // TODO: Добавить когда будут созданы интерфейсы и реализации
        // $this->app->bind(
        //     ProductRepositoryInterface::class,
        //     EloquentProductRepository::class
        // );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}