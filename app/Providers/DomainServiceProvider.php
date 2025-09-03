<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Catalog\Application\Services\CatalogService;
use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Application\Services\FilterService;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Domain\Repositories\FilterRepositoryInterface;
use App\Domain\Catalog\Infrastructure\Repositories\EloquentCategoryRepository;
use App\Domain\Catalog\Infrastructure\Repositories\EloquentFilterRepository;
use App\Domain\Manufacturers\Application\Services\ManufacturerService;
use App\Domain\Manufacturers\Domain\Repositories\ManufacturerRepositoryInterface;
use App\Domain\Manufacturers\Infrastructure\Repositories\EloquentManufacturerRepository;
use App\Domain\Products\Application\Services\FilterCacheService;
use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use App\Domain\Orders\Application\Services\OrderService;
use App\Domain\Orders\Domain\Repositories\OrderRepositoryInterface;
use App\Domain\Orders\Infrastructure\Repositories\EloquentOrderRepository;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов
     */
    public function register(): void
    {
        // Регистрация репозиториев
        $this->app->bind(
            ProductRepositoryInterface::class,
            EloquentProductRepository::class
        );

        $this->app->bind(
            CategoryRepositoryInterface::class,
            EloquentCategoryRepository::class
        );

        $this->app->bind(
            FilterRepositoryInterface::class,
            EloquentFilterRepository::class
        );

        $this->app->bind(
            ManufacturerRepositoryInterface::class,
            EloquentManufacturerRepository::class
        );

        $this->app->bind(
            OrderRepositoryInterface::class,
            EloquentOrderRepository::class
        );

        // Регистрация сервисов приложения
        $this->app->bind(ProductService::class, function ($app) {
            return new ProductService(
                $app->make(ProductRepositoryInterface::class),
                $app->make(CategoryRepositoryInterface::class)
            );
        });

        // Регистрируем CategoryCacheService как singleton для переиспользования кеша
        $this->app->singleton(CategoryCacheService::class);

        $this->app->bind(CategoryService::class, function ($app) {
            return new CategoryService(
                $app->make(CategoryRepositoryInterface::class),
                $app->make(CategoryCacheService::class)
            );
        });

        $this->app->bind(FilterService::class, function ($app) {
            return new FilterService(
                $app->make(FilterRepositoryInterface::class),
                $app->make(FilterCacheService::class)
            );
        });

        $this->app->bind(CatalogService::class, function ($app) {
            return new CatalogService(
                $app->make(CategoryService::class),
                $app->make(FilterService::class),
                $app->make(ProductService::class),
                $app->make(FilterCacheService::class)
            );
        });

        $this->app->bind(ManufacturerService::class, function ($app) {
            return new ManufacturerService(
                $app->make(ManufacturerRepositoryInterface::class)
            );
        });

        $this->app->bind(OrderService::class, function ($app) {
            return new OrderService(
                $app->make(OrderRepositoryInterface::class),
                $app->make(OrderEmailNotificationService::class)
            );
        });

        // Регистрация email сервиса для заказов
        $this->app->singleton(OrderEmailNotificationService::class);
    }

    /**
     * Загрузка сервисов
     */
    public function boot(): void
    {
        //
    }
}
