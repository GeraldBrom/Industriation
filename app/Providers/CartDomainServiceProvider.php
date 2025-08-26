<?php

namespace App\Providers;

use App\Domain\Cart\Application\Services\CartApplicationService;
use App\Domain\Cart\Domain\Repositories\CartRepositoryInterface;
use App\Domain\Cart\Domain\Services\CartDomainService;
use App\Domain\Cart\Infrastructure\Repositories\EloquentCartRepository;
use Illuminate\Support\ServiceProvider;

class CartDomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CartRepositoryInterface::class, EloquentCartRepository::class);
        
        $this->app->singleton(CartDomainService::class, function ($app) {
            return new CartDomainService();
        });
        
        $this->app->singleton(CartApplicationService::class, function ($app) {
            return new CartApplicationService(
                $app->make(CartRepositoryInterface::class),
                $app->make(\App\Domain\Products\Domain\Repositories\ProductRepositoryInterface::class),
                $app->make(CartDomainService::class)
            );
        });
    }

    public function boot(): void
    {
        //
    }
}