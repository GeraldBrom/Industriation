<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use App\Services\PageCacheService;

class PageCacheCommandsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        Config::set('page_cache.enabled', true);
        Config::set('page_cache.store', 'array');
        Config::set('cache.default', 'array');
        Config::set('page_cache.default_ttl', 60);
        
        Cache::flush();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_stats_command_works()
    {
        $this->artisan('page-cache stats')
             ->expectsOutput('📊 Page Cache Statistics')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_clear_command_works()
    {
        $this->artisan('page-cache clear --url=/api/test')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_clear_by_tags_command_works()
    {
        $this->artisan('page-cache clear --tags=catalog,products')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_clear_all_command_requires_confirmation()
    {
        $this->artisan('page-cache clear')
             ->expectsConfirmation('Clear ALL page cache?', 'no')
             ->expectsOutput('Cache clearing cancelled')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_clear_all_command_works_with_confirmation()
    {
        $this->artisan('page-cache clear')
             ->expectsConfirmation('Clear ALL page cache?', 'yes')
             ->expectsOutput('✅ All page cache cleared')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_list_command_works()
    {
        $this->artisan('page-cache list')
             ->expectsOutput('📄 Cached Pages')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_warm_command_works_when_enabled()
    {
        Config::set('page_cache.warming.enabled', true);
        Config::set('page_cache.warming.urls', ['/api/test']);
        
        $this->artisan('page-cache warm')
             ->expectsOutput('🔥 Starting cache warming...')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function page_cache_warm_command_fails_when_disabled()
    {
        Config::set('page_cache.warming.enabled', false);
        
        $this->artisan('page-cache warm')
             ->expectsOutput('Cache warming is disabled in configuration')
             ->assertExitCode(1);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function invalid_action_shows_help()
    {
        $this->artisan('page-cache invalid')
             ->expectsOutput('Invalid action: invalid')
             ->expectsOutput('Available actions: clear, stats, warm, list')
             ->assertExitCode(1);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function redis_connection_test_command_works()
    {
        $this->artisan('redis:connection')
             ->expectsOutput('🔍 Testing Redis connection...')
             ->assertExitCode(0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function redis_connection_test_shows_proper_info()
    {
        $this->artisan('redis:connection')
             ->expectsOutputToContain('Host: localhost:6379')
             ->expectsOutputToContain('Database: 0')
             ->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
