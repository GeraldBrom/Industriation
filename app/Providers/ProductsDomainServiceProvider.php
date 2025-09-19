<?php

declare(strict_types=1);

namespace App\Providers;

// use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
// use App\Domain\Products\Infrastructure\Repositories\EloquentProductRepository;
use App\Domain\Products\Application\Services\FilterCacheService;
use App\Domain\Products\Application\Services\ProductSyncService;
use App\Domain\Products\Application\Services\SkuGeneratorService;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\Services\FilterGenerationService;
use App\Domain\Products\Domain\Services\FilterCleanupService;
use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use Illuminate\Support\ServiceProvider;

class ProductsDomainServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Регистрация application services
        $this->app->singleton(SkuGeneratorService::class);
        $this->app->singleton(ProductSyncService::class);
        $this->app->singleton(FilterCacheService::class);

        // Регистрация domain services для фильтров
        $this->app->singleton(FilterConfigurationService::class);
        $this->app->singleton(AttributeUnitAnalyzer::class);
        
        // FilterTypeResolver зависит от FilterConfigurationService
        $this->app->singleton(FilterTypeResolver::class, function ($app) {
            return new FilterTypeResolver($app->make(FilterConfigurationService::class));
        });

        // FilterCleanupService зависит от FilterConfigurationService
        $this->app->singleton(FilterCleanupService::class, function ($app) {
            return new FilterCleanupService($app->make(FilterConfigurationService::class));
        });

        // FilterGenerationService зависит от других сервисов
        $this->app->singleton(FilterGenerationService::class, function ($app) {
            return new FilterGenerationService(
                $app->make(AttributeUnitAnalyzer::class),
                $app->make(FilterTypeResolver::class),
                $app->make(FilterConfigurationService::class),
                $app->make(FilterCleanupService::class)
            );
        });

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
