<?php

namespace App\Console\Commands\Cart;

use App\Domain\Cart\Application\Services\CartApplicationService;
use Illuminate\Console\Command;

class CleanupExpiredCartsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cart:cleanup-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup expired shopping carts';

    /**
     * Execute the console command.
     */
    public function handle(CartApplicationService $cartService)
    {
        $this->info('Starting cleanup of expired carts...');
        
        $deletedCount = $cartService->deleteExpiredCarts();
        
        $this->info("Cleanup completed. Deleted {$deletedCount} expired carts.");
        
        return 0;
    }
}
