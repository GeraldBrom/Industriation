<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Services\ElasticsearchService;
use Tests\TestCase;
use Mockery;
use Elastic\Elasticsearch\Client;
use Psr\Http\Message\ResponseInterface;

class ElasticsearchServiceTest extends TestCase
{
    private ElasticsearchService $elasticsearchService;
    private $mockClient;

    protected function setUp(): void
    {
        parent::setUp();

        // Мокаем конфигурацию
        config([
            'elasticsearch.host' => 'localhost',
            'elasticsearch.port' => 9200,
            'elasticsearch.scheme' => 'http',
            'elasticsearch.index_prefix' => 'test_'
        ]);

        $this->mockClient = Mockery::mock(Client::class);

        // Создаем частичный мок ElasticsearchService
        $this->elasticsearchService = Mockery::mock(ElasticsearchService::class)->makePartial();
        $this->elasticsearchService->shouldAllowMockingProtectedMethods();

        // Заменяем приватный клиент на наш мок
        $reflection = new \ReflectionClass($this->elasticsearchService);
        $clientProperty = $reflection->getProperty('client');
        $clientProperty->setAccessible(true);
        $clientProperty->setValue($this->elasticsearchService, $this->mockClient);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Тест получения имени индекса
     */
    public function test_get_index_name(): void
    {
        $indexName = $this->elasticsearchService->getIndexName('products');
        $this->assertEquals('test_products', $indexName);

        $indexName = $this->elasticsearchService->getIndexName('categories');
        $this->assertEquals('test_categories', $indexName);
    }

    /**
     * Тест пинга Elasticsearch
     */
    public function test_ping_success(): void
    {
        $mockResponse = Mockery::mock(ResponseInterface::class);
        $mockResponse->shouldReceive('getStatusCode')->andReturn(200);

        $this->mockClient
            ->shouldReceive('ping')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->elasticsearchService->ping();
        $this->assertTrue($result);
    }

    /**
     * Тест неуспешного пинга
     */
    public function test_ping_failure(): void
    {
        $this->mockClient
            ->shouldReceive('ping')
            ->once()
            ->andThrow(new \Exception('Connection failed'));

        $result = $this->elasticsearchService->ping();
        $this->assertFalse($result);
    }

    /**
     * Тест создания индекса
     */
    public function test_create_index_success(): void
    {
        $indexName = 'test_index';
        $settings = ['settings' => ['number_of_shards' => 1]];

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('create')
            ->once()
            ->with([
                'index' => $indexName,
                'body' => $settings
            ]);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->createIndex($indexName, $settings);
        $this->assertTrue($result);
    }

    /**
     * Тест ошибки при создании индекса
     */
    public function test_create_index_failure(): void
    {
        $indexName = 'test_index';
        $settings = ['settings' => ['number_of_shards' => 1]];

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('create')
            ->once()
            ->andThrow(new \Exception('Index creation failed'));

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->createIndex($indexName, $settings);
        $this->assertFalse($result);
    }

    /**
     * Тест проверки существования индекса
     */
    public function test_index_exists_true(): void
    {
        $indexName = 'existing_index';

        $mockResponse = Mockery::mock(ResponseInterface::class);
        $mockResponse->shouldReceive('getStatusCode')->andReturn(200);

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('exists')
            ->once()
            ->with(['index' => $indexName])
            ->andReturn($mockResponse);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->indexExists($indexName);
        $this->assertTrue($result);
    }

    /**
     * Тест проверки несуществующего индекса
     */
    public function test_index_exists_false(): void
    {
        $indexName = 'nonexistent_index';

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('exists')
            ->once()
            ->andThrow(new \Exception('Index not found'));

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->indexExists($indexName);
        $this->assertFalse($result);
    }

    /**
     * Тест удаления индекса
     */
    public function test_delete_index(): void
    {
        $indexName = 'test_index';

        // Мокаем проверку существования (true)
        $this->elasticsearchService
            ->shouldReceive('indexExists')
            ->once()
            ->with($indexName)
            ->andReturn(true);

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('delete')
            ->once()
            ->with(['index' => $indexName]);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->deleteIndex($indexName);
        $this->assertTrue($result);
    }

    /**
     * Тест индексации документа
     */
    public function test_index_document_success(): void
    {
        $indexName = 'test_index';
        $documentId = '1';
        $document = ['title' => 'Test Document', 'content' => 'Test content'];

        $this->mockClient
            ->shouldReceive('index')
            ->once()
            ->with([
                'index' => $indexName,
                'id' => $documentId,
                'body' => $document
            ]);

        $result = $this->elasticsearchService->indexDocument($indexName, $documentId, $document);
        $this->assertTrue($result);
    }

    /**
     * Тест ошибки при индексации документа
     */
    public function test_index_document_failure(): void
    {
        $indexName = 'test_index';
        $documentId = '1';
        $document = ['title' => 'Test Document'];

        $this->mockClient
            ->shouldReceive('index')
            ->once()
            ->andThrow(new \Exception('Indexing failed'));

        $result = $this->elasticsearchService->indexDocument($indexName, $documentId, $document);
        $this->assertFalse($result);
    }

    /**
     * Тест массовой индексации
     */
    public function test_bulk_index_success(): void
    {
        $indexName = 'test_index';
        $documents = [
            '1' => ['title' => 'Document 1'],
            '2' => ['title' => 'Document 2']
        ];

        $expectedBody = [
            ['index' => ['_index' => $indexName, '_id' => '1']],
            ['title' => 'Document 1'],
            ['index' => ['_index' => $indexName, '_id' => '2']],
            ['title' => 'Document 2']
        ];

        $mockResponse = ['errors' => false];

        $this->mockClient
            ->shouldReceive('bulk')
            ->once()
            ->with(['body' => $expectedBody])
            ->andReturn($mockResponse);

        $result = $this->elasticsearchService->bulkIndex($indexName, $documents);
        $this->assertTrue($result);
    }

    /**
     * Тест массовой индексации с ошибками
     */
    public function test_bulk_index_with_errors(): void
    {
        $indexName = 'test_index';
        $documents = ['1' => ['title' => 'Document 1']];

        $mockResponse = [
            'errors' => true,
            'items' => [
                ['index' => ['error' => ['type' => 'test_error', 'reason' => 'Test error']]]
            ]
        ];

        $this->mockClient
            ->shouldReceive('bulk')
            ->once()
            ->andReturn($mockResponse);

        $result = $this->elasticsearchService->bulkIndex($indexName, $documents);
        $this->assertFalse($result);
    }

    /**
     * Тест удаления документа
     */
    public function test_delete_document(): void
    {
        $indexName = 'test_index';
        $documentId = '1';

        $this->mockClient
            ->shouldReceive('delete')
            ->once()
            ->with([
                'index' => $indexName,
                'id' => $documentId
            ]);

        $result = $this->elasticsearchService->deleteDocument($indexName, $documentId);
        $this->assertTrue($result);
    }

    /**
     * Тест поиска документов
     */
    public function test_search_success(): void
    {
        $indexName = 'test_index';
        $query = ['query' => ['match_all' => []]];

        $mockResponse = Mockery::mock();
        $mockResponse->shouldReceive('asArray')
            ->andReturn([
                'hits' => [
                    'total' => ['value' => 1],
                    'hits' => [
                        ['_source' => ['title' => 'Test Document']]
                    ]
                ]
            ]);

        $this->mockClient
            ->shouldReceive('search')
            ->once()
            ->with([
                'index' => $indexName,
                'body' => $query
            ])
            ->andReturn($mockResponse);

        $result = $this->elasticsearchService->search($indexName, $query);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('hits', $result);
    }

    /**
     * Тест ошибки при поиске
     */
    public function test_search_failure(): void
    {
        $indexName = 'test_index';
        $query = ['query' => ['match_all' => []]];

        $this->mockClient
            ->shouldReceive('search')
            ->once()
            ->andThrow(new \Exception('Search failed'));

        $result = $this->elasticsearchService->search($indexName, $query);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Тест обновления маппинга
     */
    public function test_update_mapping(): void
    {
        $indexName = 'test_index';
        $mapping = [
            'properties' => [
                'title' => ['type' => 'text']
            ]
        ];

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('putMapping')
            ->once()
            ->with([
                'index' => $indexName,
                'body' => $mapping
            ]);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->updateMapping($indexName, $mapping);
        $this->assertTrue($result);
    }

    /**
     * Тест получения статистики индекса
     */
    public function test_get_index_stats(): void
    {
        $indexName = 'test_index';

        $mockResponse = Mockery::mock();
        $mockResponse->shouldReceive('asArray')
            ->andReturn([
                'indices' => [
                    $indexName => [
                        'total' => [
                            'docs' => ['count' => 100],
                            'store' => ['size_in_bytes' => 1024]
                        ]
                    ]
                ]
            ]);

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('stats')
            ->once()
            ->with(['index' => $indexName])
            ->andReturn($mockResponse);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->getIndexStats($indexName);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('indices', $result);
    }

    /**
     * Тест обновления индекса (refresh)
     */
    public function test_refresh_index(): void
    {
        $indexName = 'test_index';

        $mockIndices = Mockery::mock();
        $mockIndices->shouldReceive('refresh')
            ->once()
            ->with(['index' => $indexName]);

        $this->mockClient
            ->shouldReceive('indices')
            ->once()
            ->andReturn($mockIndices);

        $result = $this->elasticsearchService->refreshIndex($indexName);
        $this->assertTrue($result);
    }

    /**
     * Тест пустой массовой индексации
     */
    public function test_bulk_index_empty_documents(): void
    {
        $indexName = 'test_index';
        $documents = [];

        // При пустом массиве документов, bulk не должен вызываться
        $this->mockClient
            ->shouldNotReceive('bulk');

        $result = $this->elasticsearchService->bulkIndex($indexName, $documents);
        $this->assertTrue($result);
    }
}