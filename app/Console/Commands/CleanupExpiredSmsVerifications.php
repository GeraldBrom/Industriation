<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Auth\Application\Services\SmsAuthService;
use Illuminate\Console\Command;

class CleanupExpiredSmsVerifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sms:cleanup-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Очистить истекшие SMS верификации';

    public function __construct(
        private SmsAuthService $smsAuthService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Очистка истекших SMS верификаций...');

        $deletedCount = $this->smsAuthService->cleanupExpiredVerifications();

        $this->info("Удалено записей: {$deletedCount}");

        return 0;
    }
}
