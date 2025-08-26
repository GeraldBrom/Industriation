<?php

namespace App\Infrastructure\Queue\Jobs;

use App\Domain\Products\Application\Services\FilterCacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class UpdateCategoryFiltersJob implements ShouldQueue
{
    use Queueable;

    public int $categoryId;

    /**
     * Create a new job instance.
     */
    public function __construct(
        int $categoryId
    ) {
        $this->categoryId = $categoryId;
    }

    /**
     * Execute the job.
     */
    public function handle(FilterCacheService $filterCacheService): void
    {
        $filterCacheService->rebuildCategoryFiltersCache($this->categoryId);
    }
}
