<?php

declare(strict_types=1);

namespace App\Providers;

// use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
// use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use App\Domain\Products\Application\Services\ProductSyncService;
use App\Domain\Products\Application\Services\FilterCacheService;
use Illuminate\Support\ServiceProvider;

class ProductsDomainServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Регистрация application services
        $this->app->singleton(ProductSyncService::class);
        $this->app->singleton(FilterCacheService::class);
        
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