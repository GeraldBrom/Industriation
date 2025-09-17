<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\DomainServiceProvider::class,
    App\Providers\AuthDomainServiceProvider::class,
    App\Providers\ProductsDomainServiceProvider::class,
    App\Providers\CartDomainServiceProvider::class,
    App\Providers\WishlistDomainServiceProvider::class,
    App\Providers\ElasticsearchServiceProvider::class,
    App\Providers\ProfilerServiceProvider::class,
];
