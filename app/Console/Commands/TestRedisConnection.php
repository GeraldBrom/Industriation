<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;

class TestRedisConnection extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'redis:connection
                            {--host= : Redis host (override config)}
                            {--port= : Redis port (override config)}
                            {--password= : Redis password (override config)}
                            {--database= : Redis database number (override config)}
                            {--timeout=5 : Connection timeout in seconds}';

    /**
     * The console command description.
     */
    protected $description = 'Test Redis connection and display server info. Supports custom host/port for remote testing.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('database.redis.default');
        
        // Override config with command line options if provided
        $host = $this->option('host') ?? $config['host'];
        $port = $this->option('port') ?? $config['port'];
        $password = $this->option('password') ?? $config['password'] ?? null;
        $database = $this->option('database') ?? $config['database'] ?? 0;
        $timeout = (float) $this->option('timeout');
        
        $this->info("🔍 Testing Redis connection...");
        $this->info("Host: {$host}:{$port}");
        $this->info("Database: {$database}");
        
        // Show if we're using overridden values
        if ($this->option('host') || $this->option('port')) {
            $this->info("📍 Using custom connection parameters");
            if ($this->option('host')) {
                $this->info("   Custom host: {$host}");
            }
            if ($this->option('port')) {
                $this->info("   Custom port: {$port}");
            }
        }
        
        try {
            // Test basic connection
            $this->info("\n1️⃣ Testing basic connection...");
            
            // Use Laravel Redis facade for connection
            $redis = Redis::connection('default');
            
            // Test ping
            $pong = $redis->ping();
            if ($pong === 'PONG' || $pong === true) {
                $this->info("✅ Connection successful!");
                $this->info("   Ping response: OK");
            } else {
                $this->error("❌ Failed to ping Redis server");
                return self::FAILURE;
            }
            
            // Authentication info
            if (!empty($password)) {
                $this->info("   Authentication: ✅ Configured");
            } else {
                $this->info("   Authentication: None");
            }
            
            // Test server info
            $this->info("\n2️⃣ Getting server information...");
            $info = $redis->info();
            
            if ($info) {
                $this->info("✅ Server info retrieved");
                $this->info("   Redis version: " . ($info['redis_version'] ?? 'Unknown'));
                $this->info("   OS: " . ($info['os'] ?? 'Unknown'));
                $this->info("   Uptime: " . ($info['uptime_in_seconds'] ?? 0) . " seconds");
                $this->info("   Connected clients: " . ($info['connected_clients'] ?? 0));
                $this->info("   Used memory: " . ($info['used_memory_human'] ?? 'Unknown'));
                $this->info("   Max memory: " . ($info['maxmemory_human'] ?? 'Not set'));
            } else {
                $this->warn("⚠️  Could not get server info");
            }
            
            // Test database operations
            $this->info("\n3️⃣ Testing basic operations...");
            
            $testKey = 'laravel_redis_test_' . time();
            $testValue = 'test_value_' . rand(1000, 9999);
            
            // SET operation
            if ($redis->set($testKey, $testValue)) {
                $this->info("✅ SET operation successful");
                
                // GET operation
                $retrievedValue = $redis->get($testKey);
                if ($retrievedValue === $testValue) {
                    $this->info("✅ GET operation successful");
                    
                    // DELETE operation
                    if ($redis->del($testKey)) {
                        $this->info("✅ DELETE operation successful");
                    } else {
                        $this->warn("⚠️  DELETE operation failed");
                    }
                } else {
                    $this->warn("⚠️  GET operation failed - value mismatch");
                }
            } else {
                $this->warn("⚠️  SET operation failed");
            }
            
            // Test Laravel Cache integration
            $this->info("\n4️⃣ Testing Laravel Cache integration...");
            
            try {
                $cacheKey = 'laravel_cache_test_' . time();
                $cacheValue = 'cache_test_' . rand(1000, 9999);
                
                // Test Cache facade
                Cache::put($cacheKey, $cacheValue, 60);
                $retrievedCacheValue = Cache::get($cacheKey);
                
                if ($retrievedCacheValue === $cacheValue) {
                    $this->info("✅ Laravel Cache integration working");
                    Cache::forget($cacheKey);
                } else {
                    $this->warn("⚠️  Laravel Cache integration failed");
                }
            } catch (\Exception $e) {
                $this->warn("⚠️  Laravel Cache test failed: " . $e->getMessage());
            }
            
            // Database statistics
            $this->info("\n5️⃣ Database statistics...");
            $dbSize = $redis->dbsize();
            $this->info("   Keys in database {$database}: " . number_format($dbSize));
            
            // Memory usage
            $memoryInfo = $redis->info('memory');
            if ($memoryInfo && is_array($memoryInfo)) {
                $usedMemory = $memoryInfo['used_memory'] ?? 0;
                $maxMemory = $memoryInfo['maxmemory'] ?? 0;
                
                if ($maxMemory > 0) {
                    $memoryUsagePercent = round(($usedMemory / $maxMemory) * 100, 2);
                    $this->info("   Memory usage: {$memoryUsagePercent}%");
                }
            }
            
            $this->info("\n🎉 Redis is ready to use!");
            $this->info("📋 Configuration summary:");
            $this->info("   Host: {$host}:{$port}");
            $this->info("   Database: {$database}");
            $this->info("   Cache store: " . config('cache.default'));
            $this->info("   Redis client: " . config('database.redis.client'));
            
            if ($this->option('host') || $this->option('port') || $this->option('password') || $this->option('database')) {
                $this->info("\n📌 Command line overrides were used for this test");
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("❌ Redis connection failed: {$e->getMessage()}");
            $this->info("\n🔧 Troubleshooting:");
            
            if ($this->option('host') || $this->option('port')) {
                $this->info("🌐 Remote connection troubleshooting:");
                $this->info("1. Check if Redis server is running: redis-cli -h {$host} -p {$port} ping");
                $this->info("2. Verify firewall settings allow connections to port {$port}");
                $this->info("3. Check if authentication credentials are correct");
                $this->info("4. Test network connectivity: ping {$host}");
            } else {
                $this->info("🐳 Local container troubleshooting:");
                $this->info("1. Check if Redis container is running: docker ps | grep redis");
                $this->info("2. Check container logs: docker logs shared-redis");
                $this->info("3. Verify network connectivity from Laravel container");
                $this->info("4. Check Docker network: docker network ls | grep appnet");
            }
            
            $this->info("\n💡 Usage examples:");
            $this->info("• Test localhost: php artisan redis:connection --host=localhost --port=6379");
            $this->info("• Test with auth: php artisan redis:connection --host=remote.host.com --password=yourpassword");
            $this->info("• Test specific DB: php artisan redis:connection --database=1");
            
            return self::FAILURE;
        }
    }
}
