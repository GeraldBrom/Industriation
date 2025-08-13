<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use App\Domain\Manufacturers\Domain\Repositories\ManufacturerRepositoryInterface;
use App\Domain\Manufacturers\Infrastructure\Repositories\EloquentManufacturerRepository;
use App\Domain\Manufacturers\Application\Services\ManufacturerService;
use App\Domain\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Catalog\Infrastructure\Repositories\EloquentCategoryRepository;
use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Catalog\Application\Services\CategoryService;
use Illuminate\Support\ServiceProvider;

// Временные импорты для старого домена
use App\Domain\Categories\Domain\Repositories\CategoryRepositoryInterface as OldCategoryRepositoryInterface;
use App\Domain\Categories\Infrastructure\Repositories\EloquentCategoryRepository as OldEloquentCategoryRepository;
use App\Domain\Categories\Application\Services\CategoryService as OldCategoryService;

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
            ManufacturerRepositoryInterface::class,
            EloquentManufacturerRepository::class
        );

        // Временные биндинги для старого домена Categories
        $this->app->bind(
            OldCategoryRepositoryInterface::class,
            OldEloquentCategoryRepository::class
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

        // Временный биндинг для старого CategoryService
        $this->app->bind(OldCategoryService::class, function ($app) {
            return new OldCategoryService(
                $app->make(OldCategoryRepositoryInterface::class)
            );
        });

        $this->app->bind(ManufacturerService::class, function ($app) {
            return new ManufacturerService(
                $app->make(ManufacturerRepositoryInterface::class)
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