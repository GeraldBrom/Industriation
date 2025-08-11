<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Infrastructure\Repositories\EloquentCategoryRepository;
use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Catalog\Application\Services\CategoryService;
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

        // Регистрация сервисов приложения
        $this->app->bind(ProductService::class, function ($app) {
            return new ProductService(
                $app->make(ProductRepositoryInterface::class),
                $app->make(CategoryRepositoryInterface::class)
            );
        });

        $this->app->bind(CategoryService::class, function ($app) {
            return new CategoryService(
                $app->make(CategoryRepositoryInterface::class)
            );
        });
    }

    /**
     * Загрузка сервисов
     */
    public function boot(): void
    {
        //
    }
} 