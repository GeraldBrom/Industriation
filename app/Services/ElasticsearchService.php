<?php

declare(strict_types=1);

namespace App\Services;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Support\Facades\Log;

class ElasticsearchService
{
    private Client $client;
    private string $indexPrefix;

    public function __construct()
    {
        // Формируем URL для подключения
        $host = config('elasticsearch.host', 'localhost');
        $port = config('elasticsearch.port', 9200);
        $scheme = config('elasticsearch.scheme', 'http');
        $user = config('elasticsearch.user');
        $password = config('elasticsearch.password');

        // Строим URL подключения
        $url = "{$scheme}://";
        if ($user && $password) {
            $url .= "{$user}:{$password}@";
        }
        $url .= "{$host}:{$port}";

        $this->client = ClientBuilder::create()
            ->setHosts([$url])
            ->build();

        $this->indexPrefix = config('elasticsearch.index_prefix', 'industriation_');
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getIndexName(string $type): string
    {
        return $this->indexPrefix . $type;
    }

    /**
     * Проверить подключение к Elasticsearch
     */
    public function ping(): bool
    {
        try {
            $response = $this->client->ping();
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            Log::error('Elasticsearch ping failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Создать индекс с настройками
     */
    public function createIndex(string $indexName, array $settings): bool
    {
        try {
            $params = [
                'index' => $indexName,
                'body' => $settings
            ];

            $this->client->indices()->create($params);
            Log::info("Index {$indexName} created successfully");
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to create index {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Проверить существование индекса
     */
    public function indexExists(string $indexName): bool
    {
        try {
            return $this->client->indices()->exists(['index' => $indexName])->getStatusCode() === 200;
        } catch (\Exception $e) {
            Log::error("Failed to check index existence {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Удалить индекс
     */
    public function deleteIndex(string $indexName): bool
    {
        try {
            if ($this->indexExists($indexName)) {
                $this->client->indices()->delete(['index' => $indexName]);
                Log::info("Index {$indexName} deleted successfully");
            }
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to delete index {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Обновить настройки индекса
     */
    public function updateIndexSettings(string $indexName, array $settings): bool
    {
        try {
            $this->client->indices()->putSettings([
                'index' => $indexName,
                'body' => $settings
            ]);
            Log::info("Index settings for {$indexName} updated successfully");
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to update index settings for {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Индексировать документ
     */
    public function indexDocument(string $indexName, string $id, array $document): bool
    {
        try {
            $params = [
                'index' => $indexName,
                'id' => $id,
                'body' => $document
            ];

            $this->client->index($params);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to index document {$id} in {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Массовая индексация документов с оптимизацией размера
     */
    public function bulkIndex(string $indexName, array $documents): bool
    {
        try {
            $body = [];
            
            foreach ($documents as $id => $document) {
                $body[] = [
                    'index' => [
                        '_index' => $indexName,
                        '_id' => $id
                    ]
                ];
                $body[] = $document;
            }

            if (!empty($body)) {
                // Добавляем параметры для оптимизации bulk операций
                $params = [
                    'body' => $body,
                    'timeout' => '60s',
                    'refresh' => false, // Не обновляем индекс сразу для скорости
                ];
                
                $response = $this->client->bulk($params);
                
                if ($response['errors']) {
                    Log::warning("Some documents failed to index in bulk operation");
                    foreach ($response['items'] as $item) {
                        if (isset($item['index']['error'])) {
                            Log::error("Bulk index error: " . json_encode($item['index']['error']));
                        }
                    }
                }
                
                return !$response['errors'];
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to bulk index documents in {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Удалить документ
     */
    public function deleteDocument(string $indexName, string $id): bool
    {
        try {
            $this->client->delete([
                'index' => $indexName,
                'id' => $id
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to delete document {$id} from {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Поиск документов
     */
    public function search(string $indexName, array $query): array
    {
        try {
            $params = [
                'index' => $indexName,
                'body' => $query
            ];

            $response = $this->client->search($params);
            return $response->asArray();
        } catch (\Exception $e) {
            Log::error("Search failed in {$indexName}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Обновить маппинг индекса
     */
    public function updateMapping(string $indexName, array $mapping): bool
    {
        try {
            $this->client->indices()->putMapping([
                'index' => $indexName,
                'body' => $mapping
            ]);
            Log::info("Mapping for {$indexName} updated successfully");
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to update mapping for {$indexName}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Получить статистику индекса
     */
    public function getIndexStats(string $indexName): array
    {
        try {
            $response = $this->client->indices()->stats(['index' => $indexName]);
            return $response->asArray();
        } catch (\Exception $e) {
            Log::error("Failed to get stats for {$indexName}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Обновить индекс (refresh)
     */
    public function refreshIndex(string $indexName): bool
    {
        try {
            $this->client->indices()->refresh(['index' => $indexName]);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to refresh index {$indexName}: " . $e->getMessage());
            return false;
        }
    }
}
