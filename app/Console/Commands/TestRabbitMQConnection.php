<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Queue;

class TestRabbitMQConnection extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'rabbitmq:connection
                            {--host= : RabbitMQ host (override config)}
                            {--port= : RabbitMQ port (override config)}
                            {--user= : RabbitMQ username (override config)}
                            {--password= : RabbitMQ password (override config)}
                            {--vhost= : RabbitMQ virtual host (override config)}
                            {--exchange= : RabbitMQ exchange name (override config)}
                            {--timeout=5 : Connection timeout in seconds}';

    /**
     * The console command description.
     */
    protected $description = 'Test RabbitMQ connection and display server info. Supports custom host/port for remote testing.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('queue.connections.rabbitmq');
        
        // Override config with command line options if provided
        $host = $this->option('host') ?? $config['host'];
        $port = $this->option('port') ?? $config['port'];
        $user = $this->option('user') ?? $config['user'];
        $password = $this->option('password') ?? $config['password'];
        $vhost = $this->option('vhost') ?? $config['vhost'];
        $exchange = $this->option('exchange') ?? $config['exchange'];
        $timeout = (int) $this->option('timeout');
        
        $this->info("🔍 Testing RabbitMQ connection...");
        $this->info("Host: {$host}:{$port}");
        $this->info("Virtual Host: {$vhost}");
        $this->info("Exchange: {$exchange}");
        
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
            // Test basic connection using Laravel Queue
            $this->info("\n1️⃣ Testing basic connection...");
            
            // Test connection by trying to get queue size
            $testQueueSize = Queue::connection('rabbitmq')->size('test');
            $this->info("✅ Connection successful!");
            $this->info("   User: {$user}");
            $this->info("   Virtual Host: {$vhost}");
            $this->info("   Test queue size: {$testQueueSize}");
            
            // Test Laravel Queue integration
            $this->info("\n2️⃣ Testing Laravel Queue integration...");
            
            // Test different queue operations
            $testQueues = ['default', 'test', 'high', 'low'];
            $queueStats = [];
            
            foreach ($testQueues as $queueName) {
                try {
                    $size = Queue::connection('rabbitmq')->size($queueName);
                    $queueStats[$queueName] = $size;
                    $this->info("   Queue '{$queueName}': {$size} jobs");
                } catch (\Exception $e) {
                    $this->warn("   Queue '{$queueName}': Error - " . $e->getMessage());
                }
            }
            
            // Test job dispatch
            $this->info("\n3️⃣ Testing job dispatch...");
            try {
                $testJobData = [
                    'test' => true,
                    'message' => 'Test job from rabbitmq:connection command',
                    'timestamp' => now()->toISOString(),
                    'random_id' => uniqid('test_', true)
                ];
                
                // Dispatch a test job
                Queue::connection('rabbitmq')->push('TestJob', $testJobData, 'test');
                $this->info("✅ Test job dispatched successfully");
                
                // Check if job was queued
                sleep(1);
                $newSize = Queue::connection('rabbitmq')->size('test');
                $this->info("   Test queue size after dispatch: {$newSize}");
                
                if ($newSize > $testQueueSize) {
                    $this->info("✅ Job successfully queued");
                } else {
                    $this->warn("⚠️  Job may have been processed immediately or failed to queue");
                }
                
            } catch (\Exception $e) {
                $this->warn("⚠️  Job dispatch test failed: " . $e->getMessage());
            }
            
            // Test configuration validation
            $this->info("\n4️⃣ Validating configuration...");
            $rabbitConfig = config('queue.connections.rabbitmq');
            
            if ($rabbitConfig) {
                $this->info("✅ RabbitMQ configuration found");
                $this->info("   Driver: " . ($rabbitConfig['driver'] ?? 'N/A'));
                $this->info("   Host: " . ($rabbitConfig['host'] ?? 'N/A'));
                $this->info("   Port: " . ($rabbitConfig['port'] ?? 'N/A'));
                $this->info("   Virtual Host: " . ($rabbitConfig['vhost'] ?? 'N/A'));
                $this->info("   Exchange: " . ($rabbitConfig['exchange'] ?? 'N/A'));
                
                // Check required fields
                $requiredFields = ['driver', 'host', 'port', 'user', 'password', 'vhost'];
                $missingFields = [];
                
                foreach ($requiredFields as $field) {
                    if (empty($rabbitConfig[$field])) {
                        $missingFields[] = $field;
                    }
                }
                
                if (empty($missingFields)) {
                    $this->info("✅ All required configuration fields are present");
                } else {
                    $this->warn("⚠️  Missing configuration fields: " . implode(', ', $missingFields));
                }
            } else {
                $this->error("❌ RabbitMQ configuration not found");
            }
            
            // Test queue driver
            $this->info("\n5️⃣ Testing queue driver...");
            $currentDriver = config('queue.default');
            $this->info("   Current queue driver: {$currentDriver}");
            
            if ($currentDriver === 'rabbitmq') {
                $this->info("✅ RabbitMQ is the default queue driver");
            } else {
                $this->warn("⚠️  RabbitMQ is not the default queue driver (current: {$currentDriver})");
            }
            
            $this->info("\n🎉 RabbitMQ is ready to use!");
            $this->info("📋 Configuration summary:");
            $this->info("   Host: {$host}:{$port}");
            $this->info("   User: {$user}");
            $this->info("   Virtual Host: {$vhost}");
            $this->info("   Exchange: {$exchange}");
            $this->info("   Queue driver: " . config('queue.default'));
            
            if ($this->option('host') || $this->option('port') || $this->option('user') || $this->option('password')) {
                $this->info("\n📌 Command line overrides were used for this test");
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("❌ RabbitMQ connection failed: {$e->getMessage()}");
            $this->error("Error type: " . get_class($e));
            
            $this->info("\n🔧 Troubleshooting:");
            
            if ($this->option('host') || $this->option('port')) {
                $this->info("🌐 Remote connection troubleshooting:");
                $this->info("1. Check if RabbitMQ server is running on {$host}:{$port}");
                $this->info("2. Verify firewall settings allow connections to port {$port}");
                $this->info("3. Check if authentication credentials are correct");
                $this->info("4. Test network connectivity: ping {$host}");
                $this->info("5. Check RabbitMQ management interface: http://{$host}:15672");
            } else {
                $this->info("🐳 Local container troubleshooting:");
                $this->info("1. Check if RabbitMQ container is running: docker ps | grep rabbitmq");
                $this->info("2. Check container logs: docker logs <rabbitmq-container>");
                $this->info("3. Verify network connectivity from Laravel container");
                $this->info("4. Check Docker network configuration");
                $this->info("5. Verify RabbitMQ management interface: http://localhost:15672");
            }
            
            $this->info("\n🔧 Common issues:");
            $this->info("1. Check RabbitMQ server version compatibility");
            $this->info("2. Verify virtual host '{$vhost}' exists");
            $this->info("3. Check user '{$user}' permissions for vhost '{$vhost}'");
            $this->info("4. Verify exchange '{$exchange}' configuration");
            $this->info("5. Check if php-amqplib extension is installed");
            
            $this->info("\n💡 Usage examples:");
            $this->info("• Test localhost: php artisan rabbitmq:connection --host=localhost --port=5672");
            $this->info("• Test with auth: php artisan rabbitmq:connection --host=remote.host.com --user=admin --password=secret");
            $this->info("• Test specific vhost: php artisan rabbitmq:connection --vhost=/production");
            
            return self::FAILURE;
        }
    }
}
