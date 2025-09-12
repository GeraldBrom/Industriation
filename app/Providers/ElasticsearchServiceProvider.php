<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\ElasticsearchService;
use App\Services\ProductIndexer;
use App\Services\ProductSearchService;
use Illuminate\Support\ServiceProvider;

class ElasticsearchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Регистрируем ElasticsearchService как синглтон
        $this->app->singleton(ElasticsearchService::class, function ($app) {
            return new ElasticsearchService();
        });

        // Регистрируем ProductIndexer
        $this->app->singleton(ProductIndexer::class, function ($app) {
            return new ProductIndexer($app->make(ElasticsearchService::class));
        });

        // Регистрируем ProductSearchService
        $this->app->singleton(ProductSearchService::class, function ($app) {
            return new ProductSearchService($app->make(ElasticsearchService::class));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Регистрируем консольные команды
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\ElasticsearchIndexCommand::class,
                \App\Console\Commands\ElasticsearchReindexCommand::class,
                \App\Console\Commands\ElasticsearchReindexSafeCommand::class,
                \App\Console\Commands\ElasticsearchTestCommand::class,
            ]);
        }

        // Регистрируем обсервер для автоматической синхронизации товаров (только не в тестах)
        if (!app()->environment('testing')) {
            \App\Models\Product::observe(\App\Observers\ProductObserver::class);
        }
    }
}
