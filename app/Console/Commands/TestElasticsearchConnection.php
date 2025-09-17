<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestElasticsearchConnection extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:connection
                            {--host= : Elasticsearch host (override config)}
                            {--port= : Elasticsearch port (override config)}
                            {--user= : Username for authentication (override config)}
                            {--pass= : Password for authentication (override config)}';

    /**
     * The console command description.
     */
    protected $description = 'Test Elasticsearch connection and display cluster info. Supports custom host/port for remote testing.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('services.elasticsearch');
        
        // Override config with command line options if provided
        $host = $this->option('host') ?? $config['host'];
        $port = $this->option('port') ?? $config['port'];
        $user = $this->option('user') ?? $config['user'] ?? null;
        $pass = $this->option('pass') ?? $config['pass'] ?? null;
        $scheme = $config['scheme'] ?? 'http';
        $timeout = $config['timeout'] ?? 30;
        
        $baseUrl = $scheme . '://' . $host . ':' . $port;
        
        $this->info("🔍 Testing Elasticsearch connection...");
        $this->info("Host: {$baseUrl}");
        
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
            // Подготовка HTTP клиента с аутентификацией
            $http = Http::timeout($timeout);
            
            // Добавляем аутентификацию если есть пользователь
            if (!empty($user) && !empty($pass)) {
                $http = $http->withBasicAuth($user, $pass);
                $this->info("   Authentication: {$user}");
                if ($this->option('user') || $this->option('pass')) {
                    $this->info("   📍 Using custom authentication");
                }
            } else {
                $this->info("   Authentication: None");
            }
            
            // Test basic connection
            $this->info("\n1️⃣ Testing basic connection...");
            $response = $http->get($baseUrl);
            
            if ($response->successful()) {
                $data = $response->json();
                $this->info("✅ Connection successful!");
                $this->info("   Name: {$data['name']}");
                $this->info("   Version: {$data['version']['number']}");
                $this->info("   Cluster: {$data['cluster_name']}");
            } else {
                $this->error("❌ Connection failed with status: {$response->status()}");
                return 1;
            }

            // Test cluster health
            $this->info("\n2️⃣ Testing cluster health...");
            $healthResponse = $http->get($baseUrl . '/_cluster/health');
            
            if ($healthResponse->successful()) {
                $health = $healthResponse->json();
                $status = $health['status'];
                $statusEmoji = match($status) {
                    'green' => '🟢',
                    'yellow' => '🟡',
                    'red' => '🔴',
                    default => '⚪'
                };
                
                $this->info("✅ Cluster health: {$statusEmoji} {$status}");
                $this->info("   Nodes: {$health['number_of_nodes']}");
                $this->info("   Data nodes: {$health['number_of_data_nodes']}");
                $this->info("   Active shards: {$health['active_shards']}");
            } else {
                $this->warn("⚠️  Could not get cluster health");
            }

            // Test indices list
            $this->info("\n3️⃣ Testing indices access...");
            $indicesResponse = $http->get($baseUrl . '/_cat/indices?v');
            
            if ($indicesResponse->successful()) {
                $this->info("✅ Indices accessible");
                if ($indicesResponse->body()) {
                    $lines = explode("\n", trim($indicesResponse->body()));
                    $this->info("   Total indices: " . (count($lines) - 1)); // -1 for header
                } else {
                    $this->info("   No indices found");
                }
            } else {
                $this->warn("⚠️  Could not list indices");
            }

            $this->info("\n🎉 Elasticsearch is ready to use!");
            $this->info("📋 Configuration summary:");
            $this->info("   Host: {$host}:{$port}");
            $this->info("   Scheme: {$scheme}");
            $this->info("   Index prefix: " . ($config['index_prefix'] ?? 'none'));
            $this->info("   Timeout: {$timeout}s");
            
            if ($this->option('host') || $this->option('port') || $this->option('user') || $this->option('pass')) {
                $this->info("\n📌 Command line overrides were used for this test");
            }
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Connection failed: {$e->getMessage()}");
            $this->info("\n🔧 Troubleshooting:");
            
            if ($this->option('host') || $this->option('port')) {
                $this->info("🌐 Remote connection troubleshooting:");
                $this->info("1. Check if the remote Elasticsearch is accessible: curl -u user:pass {$baseUrl}");
                $this->info("2. Verify firewall settings allow connections to port {$port}");
                $this->info("3. Check if authentication credentials are correct");
                $this->info("4. Test network connectivity: ping {$host}");
            } else {
                $this->info("🐳 Local container troubleshooting:");
                $this->info("1. Check if Elasticsearch container is running: docker ps | grep elasticsearch");
                $this->info("2. Check container logs: docker logs elasticsearch");
                $this->info("3. Verify network connectivity from Laravel container");
            }
            
            $this->info("\n💡 Usage examples:");
            $this->info("• Test localhost: php artisan elasticsearch:connection --host=localhost --port=9200");
            $this->info("• Test with auth: php artisan elasticsearch:connection --host=remote.host.com --user=elastic --pass=password");
            
            return 1;
        }
    }
}
