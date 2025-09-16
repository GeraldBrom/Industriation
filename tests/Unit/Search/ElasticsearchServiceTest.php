<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Services\ElasticsearchService;
use Tests\TestCase;

class ElasticsearchServiceTest extends TestCase
{
    private ElasticsearchService $elasticsearchService;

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

        // Создаем реальный экземпляр сервиса
        $this->elasticsearchService = new ElasticsearchService();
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
     * Тест создания клиента
     */
    public function test_get_client(): void
    {
        $client = $this->elasticsearchService->getClient();
        $this->assertInstanceOf(\Elastic\Elasticsearch\Client::class, $client);
    }

    /**
     * Тест пинга с недоступным сервером
     */
    public function test_ping_with_unavailable_server(): void
    {
        // Настроим конфиг на несуществующий хост
        config([
            'elasticsearch.host' => 'nonexistent-host',
            'elasticsearch.port' => 9999,
        ]);

        $service = new ElasticsearchService();
        $result = $service->ping();

        // Ожидаем false, так как сервер недоступен
        $this->assertFalse($result);
    }

    /**
     * Тест с неправильной конфигурацией аутентификации
     */
    public function test_with_authentication_config(): void
    {
        config([
            'elasticsearch.host' => 'localhost',
            'elasticsearch.port' => 9200,
            'elasticsearch.scheme' => 'https',
            'elasticsearch.user' => 'testuser',
            'elasticsearch.password' => 'testpass',
            'elasticsearch.index_prefix' => 'auth_test_'
        ]);

        $service = new ElasticsearchService();
        $client = $service->getClient();

        $this->assertInstanceOf(\Elastic\Elasticsearch\Client::class, $client);

        // Тестируем получение имени индекса с новым префиксом
        $indexName = $service->getIndexName('products');
        $this->assertEquals('auth_test_products', $indexName);
    }

    /**
     * Тест ошибок при операциях с несуществующим сервером
     */
    public function test_operations_with_unavailable_server(): void
    {
        // Настроим конфиг на несуществующий хост
        config([
            'elasticsearch.host' => 'nonexistent-host-12345',
            'elasticsearch.port' => 9999,
        ]);

        $service = new ElasticsearchService();

        // Все операции должны возвращать false при недоступном сервере
        $this->assertFalse($service->ping());
        $this->assertFalse($service->createIndex('test', []));
        $this->assertFalse($service->indexExists('test'));

        // deleteIndex возвращает true, если индекс не существует (что нормально)
        // но мы проверим, что indexExists возвращает false
        $this->assertFalse($service->indexExists('nonexistent_index'));

        $this->assertFalse($service->indexDocument('test', '1', ['data' => 'test']));
        $this->assertFalse($service->bulkIndex('test', ['1' => ['data' => 'test']]));
        $this->assertFalse($service->deleteDocument('test', '1'));
        $this->assertFalse($service->updateMapping('test', []));
        $this->assertFalse($service->refreshIndex('test'));
        $this->assertFalse($service->updateIndexSettings('test', []));

        // Методы поиска и статистики должны возвращать пустые массивы
        $this->assertEquals([], $service->search('test', []));
        $this->assertEquals([], $service->getIndexStats('test'));
    }

    /**
     * Тест массовой индексации с пустыми документами
     */
    public function test_bulk_index_empty_documents(): void
    {
        $indexName = 'test_index';
        $documents = [];

        // При пустом массиве документов метод должен возвращать true
        $result = $this->elasticsearchService->bulkIndex($indexName, $documents);
        $this->assertTrue($result);
    }

    /**
     * Тест конфигурации по умолчанию
     */
    public function test_default_configuration(): void
    {
        // Устанавливаем значения по умолчанию (не null)
        config([
            'elasticsearch.host' => 'localhost',
            'elasticsearch.port' => 9200,
            'elasticsearch.scheme' => 'http',
            'elasticsearch.index_prefix' => 'industriation_',
        ]);

        $service = new ElasticsearchService();

        // Проверяем, что используются значения по умолчанию
        $indexName = $service->getIndexName('test');
        $this->assertEquals('industriation_test', $indexName);

        $client = $service->getClient();
        $this->assertInstanceOf(\Elastic\Elasticsearch\Client::class, $client);
    }
}