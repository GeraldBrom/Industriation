<?php

declare(strict_types=1);

namespace App\Jobs\RabbitMQ\Traits;

use App\Domain\Products\Application\Services\SkuGeneratorService;

trait SkuGeneratorTrait
{
    /**
     * Безопасная генерация SKU
     */
    protected function generateSafeSku(array $eventData): string
    {
        $skuGenerator = app(SkuGeneratorService::class);
        return $skuGenerator->generateSafeSku($eventData);
    }
}
