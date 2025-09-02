<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Wishlist\Domain\Repositories\WishlistRepositoryInterface;
use App\Domain\Wishlist\Infrastructure\Repositories\EloquentWishlistRepository;
use Illuminate\Support\ServiceProvider;

class WishlistDomainServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов
     */
    public function register(): void
    {
        $this->app->bind(
            WishlistRepositoryInterface::class,
            EloquentWishlistRepository::class
        );
    }

    /**
     * Загрузка сервисов
     */
    public function boot(): void
    {
        //
    }
}
