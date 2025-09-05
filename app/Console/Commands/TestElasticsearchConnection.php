<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestElasticsearchConnection extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:test';

    /**
     * The console command description.
     */
    protected $description = 'Test Elasticsearch connection and display cluster info';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = config('services.elasticsearch');
        $baseUrl = $config['scheme'] . '://' . $config['host'] . ':' . $config['port'];
        
        $this->info("🔍 Testing Elasticsearch connection...");
        $this->info("Host: {$baseUrl}");
        
        try {
            // Подготовка HTTP клиента с аутентификацией
            $http = Http::timeout($config['timeout']);
            
            // Добавляем аутентификацию если есть пользователь
            if (!empty($config['user']) && !empty($config['pass'])) {
                $http = $http->withBasicAuth($config['user'], $config['pass']);
                $this->info("   Authentication: {$config['user']}");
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
            $this->info("📋 Configuration:");
            $this->info("   Index prefix: {$config['index_prefix']}");
            $this->info("   Timeout: {$config['timeout']}s");
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Connection failed: {$e->getMessage()}");
            $this->info("\n🔧 Troubleshooting:");
            $this->info("1. Check if Elasticsearch container is running: docker ps | grep elasticsearch");
            $this->info("2. Check container logs: docker logs elasticsearch");
            $this->info("3. Verify network connectivity from Laravel container");
            
            return 1;
        }
    }
}
