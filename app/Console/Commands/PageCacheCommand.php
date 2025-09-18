<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PageCacheService;
use Illuminate\Support\Facades\Http;

class PageCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'page-cache 
                            {action : Action to perform (clear|stats|warm|list)}
                            {--tags=* : Tags to clear (for clear action)}
                            {--url= : Specific URL to clear}
                            {--auth= : Auth status for clearing specific URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage page cache (clear, stats, warm, list)';

    public function __construct(
        private PageCacheService $pageCacheService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        return match ($action) {
            'clear' => $this->handleClear(),
            'stats' => $this->handleStats(),
            'warm' => $this->handleWarm(),
            'list' => $this->handleList(),
            default => $this->handleInvalidAction($action),
        };
    }

    /**
     * Handle cache clearing
     */
    private function handleClear(): int
    {
        $tags = $this->option('tags');
        $url = $this->option('url');
        $authStatus = $this->option('auth');

        if ($url) {
            // Очищаем кэш для конкретной страницы
            $this->info("Clearing cache for URL: {$url}");
            $result = $this->pageCacheService->clearPage($url, $authStatus);
            
            if ($result) {
                $this->info("✅ Cache cleared for URL: {$url}");
            } else {
                $this->error("❌ Failed to clear cache for URL: {$url}");
                return 1;
            }
        } elseif (!empty($tags)) {
            // Очищаем кэш по тегам
            $this->info("Clearing cache by tags: " . implode(', ', $tags));
            $result = $this->pageCacheService->clearByTags($tags);
            
            if ($result) {
                $this->info("✅ Cache cleared for tags: " . implode(', ', $tags));
            } else {
                $this->error("❌ Failed to clear cache for tags: " . implode(', ', $tags));
                return 1;
            }
        } else {
            // Очищаем весь кэш страниц
            if ($this->confirm('Clear ALL page cache?', false)) {
                $this->info("Clearing all page cache...");
                $result = $this->pageCacheService->clearAll();
                
                if ($result) {
                    $this->info("✅ All page cache cleared");
                } else {
                    $this->error("❌ Failed to clear all page cache");
                    return 1;
                }
            } else {
                $this->info("Cache clearing cancelled");
            }
        }

        return 0;
    }

    /**
     * Handle cache statistics
     */
    private function handleStats(): int
    {
        $this->info("📊 Page Cache Statistics");
        $this->newLine();

        $stats = $this->pageCacheService->getStats();

        $this->table(
            ['Parameter', 'Value'],
            [
                ['Cache Driver', $stats['driver']],
                ['Hit Rate', $stats['hit_rate']],
                ['Total Reads', number_format($stats['total_reads'])],
                ['Total Writes', number_format($stats['total_writes'])],
                ['Total Misses', number_format($stats['total_misses'])],
                ['Statistics Since', $stats['started_at']],
            ]
        );

        $this->newLine();
        $this->info("📄 Page Configurations:");
        
        foreach ($stats['configs'] as $type => $config) {
            $this->line("  {$type}: TTL {$config['ttl']}min, Tags: " . implode(', ', $config['tags']));
        }

        // Показываем список кэшированных страниц (для Redis)
        $pages = $this->pageCacheService->getCachedPages(10);
        if (!empty($pages)) {
            $this->newLine();
            $this->info("🗂️ Recently Cached Pages (first 10):");
            
            $tableData = [];
            foreach ($pages as $page) {
                $tableData[] = [
                    substr($page['key'], 0, 50) . '...',
                    $page['cached_at'],
                    $this->formatBytes($page['size']),
                ];
            }
            
            $this->table(['Cache Key', 'Cached At', 'Size'], $tableData);
        }

        return 0;
    }

    /**
     * Handle cache warming
     */
    private function handleWarm(): int
    {
        if (!config('page_cache.warming.enabled', false)) {
            $this->error("Cache warming is disabled in configuration");
            return 1;
        }

        $urls = config('page_cache.warming.urls', []);
        
        if (empty($urls)) {
            $this->error("No URLs configured for warming");
            return 1;
        }

        $this->info("🔥 Starting cache warming...");
        $this->newLine();

        $baseUrl = config('app.url');
        $concurrent = config('page_cache.warming.concurrent_requests', 3);
        
        $progress = $this->output->createProgressBar(count($urls));
        $progress->start();

        $successful = 0;
        $failed = 0;

        // Разбиваем URL на группы для параллельных запросов
        $chunks = array_chunk($urls, $concurrent);
        
        foreach ($chunks as $urlChunk) {
            $responses = [];
            
            // Выполняем параллельные HTTP запросы
            foreach ($urlChunk as $url) {
                $fullUrl = $baseUrl . $url;
                try {
                    $response = Http::timeout(30)->get($fullUrl);
                    $responses[] = [
                        'url' => $url,
                        'status' => $response->status(),
                        'success' => $response->successful(),
                    ];
                } catch (\Exception $e) {
                    $responses[] = [
                        'url' => $url,
                        'status' => 0,
                        'success' => false,
                        'error' => $e->getMessage(),
                    ];
                }
                
                $progress->advance();
            }
            
            // Подсчитываем результаты
            foreach ($responses as $response) {
                if ($response['success']) {
                    $successful++;
                } else {
                    $failed++;
                }
            }
        }

        $progress->finish();
        $this->newLine(2);

        $this->info("✅ Cache warming completed!");
        $this->info("   Successful: {$successful}");
        
        if ($failed > 0) {
            $this->warn("   Failed: {$failed}");
        }

        return 0;
    }

    /**
     * Handle cache listing
     */
    private function handleList(): int
    {
        $this->info("📄 Cached Pages");
        $this->newLine();

        $pages = $this->pageCacheService->getCachedPages(50);
        
        if (empty($pages)) {
            $this->info("No cached pages found");
            return 0;
        }

        $tableData = [];
        foreach ($pages as $page) {
            $tableData[] = [
                substr($page['key'], 0, 60),
                $page['cached_at'],
                $this->formatBytes($page['size']),
            ];
        }

        $this->table(['Cache Key', 'Cached At', 'Size'], $tableData);
        
        if (count($pages) >= 50) {
            $this->info("Showing first 50 entries. Use 'page-cache stats' for complete overview.");
        }

        return 0;
    }

    /**
     * Handle invalid action
     */
    private function handleInvalidAction(string $action): int
    {
        $this->error("Invalid action: {$action}");
        $this->info("Available actions: clear, stats, warm, list");
        $this->newLine();
        $this->info("Examples:");
        $this->line("  php artisan page-cache clear");
        $this->line("  php artisan page-cache clear --tags=catalog,products");
        $this->line("  php artisan page-cache clear --url=/api/catalog");
        $this->line("  php artisan page-cache stats");
        $this->line("  php artisan page-cache warm");
        $this->line("  php artisan page-cache list");
        
        return 1;
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $size): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, 2) . ' ' . $units[$i];
    }
}
