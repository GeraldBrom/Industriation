<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Регистрируем доменные Service Providers
        $this->app->register(UsersDomainServiceProvider::class);
        $this->app->register(ContactsDomainServiceProvider::class);
        
        // Регистрируем инфраструктурные сервисы
        $this->app->singleton(\App\Infrastructure\Auth\Services\AuthorizationService::class);
        $this->app->singleton(\App\Infrastructure\Cache\Services\CacheInvalidationService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Принудительное использование HTTPS для asset URLs
        if (app()->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        
        // Принудительное использование HTTPS для медиа файлов
        if (config('app.force_https', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
