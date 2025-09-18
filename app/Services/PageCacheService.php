<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PageCacheService
{
    private const CACHE_PREFIX = 'page_cache:';
    private const STATS_PREFIX = 'page_cache_stats:';
    private const DEFAULT_TTL_MINUTES = 60;
    
    /**
     * Конфигурация для различных типов страниц
     */
    private const PAGE_CONFIGS = [
        'catalog' => [
            'ttl' => 120, // 2 часа для каталога
            'vary_by_auth' => true,
            'tags' => ['catalog', 'products'],
        ],
        'category' => [
            'ttl' => 180, // 3 часа для категорий
            'vary_by_auth' => true,
            'tags' => ['catalog', 'categories'],
        ],
        'product' => [
            'ttl' => 240, // 4 часа для товаров
            'vary_by_auth' => true,
            'tags' => ['products'],
        ],
        'manufacturer' => [
            'ttl' => 360, // 6 часов для производителей
            'vary_by_auth' => false,
            'tags' => ['manufacturers'],
        ],
        'search' => [
            'ttl' => 30, // 30 минут для поиска
            'vary_by_auth' => true,
            'tags' => ['search'],
        ],
    ];

    /**
     * Получить конфигурацию для страницы по URL
     */
    public function getPageConfig(string $url): array
    {
        $defaultConfig = [
            'ttl' => self::DEFAULT_TTL_MINUTES,
            'vary_by_auth' => true,
            'tags' => ['pages'],
        ];

        // Определяем тип страницы по URL
        if (str_contains($url, '/catalog/products/')) {
            return self::PAGE_CONFIGS['product'];
        } elseif (str_contains($url, '/catalog/categories/')) {
            return self::PAGE_CONFIGS['category'];
        } elseif (str_contains($url, '/catalog/search') || str_contains($url, '/search')) {
            return self::PAGE_CONFIGS['search'];
        } elseif (str_contains($url, '/catalog')) {
            return self::PAGE_CONFIGS['catalog'];
        } elseif (str_contains($url, '/manufacturers')) {
            return self::PAGE_CONFIGS['manufacturer'];
        }

        return $defaultConfig;
    }

    /**
     * Генерирует ключ кэша для запроса
     */
    public function generateCacheKey(Request $request, array $config = null): string
    {
        if ($config === null) {
            $config = $this->getPageConfig($request->url());
        }

        $url = $request->url();
        $queryString = $request->getQueryString() ?: '';
        
        $keyComponents = [
            'url' => $url,
            'query' => $queryString,
            'lang' => $request->header('Accept-Language', 'ru'),
        ];

        // Добавляем статус авторизации если нужно
        if ($config['vary_by_auth']) {
            $keyComponents['auth'] = $this->getAuthStatus($request);
        }

        return self::CACHE_PREFIX . md5(serialize($keyComponents));
    }

    /**
     * Кэширует страницу
     */
    public function cachePage(string $cacheKey, string $content, array $headers, int $status, array $config = null): void
    {
        if ($config === null) {
            $config = ['ttl' => self::DEFAULT_TTL_MINUTES, 'tags' => ['pages']];
        }

        $cachedData = [
            'content' => $content,
            'headers' => $headers,
            'status' => $status,
            'cached_at' => now()->timestamp,
            'config' => $config,
        ];

        $ttlMinutes = $config['ttl'] ?? self::DEFAULT_TTL_MINUTES;
        
        if (Cache::supportsTags()) {
            Cache::tags($config['tags'])->put($cacheKey, $cachedData, now()->addMinutes($ttlMinutes));
        } else {
            Cache::put($cacheKey, $cachedData, now()->addMinutes($ttlMinutes));
        }

        // Обновляем статистику
        $this->updateCacheStats('hit_write');
    }

    /**
     * Получает страницу из кэша
     */
    public function getFromCache(string $cacheKey): ?array
    {
        $cachedData = Cache::get($cacheKey);
        
        if ($cachedData !== null) {
            $this->updateCacheStats('hit_read');
            return $cachedData;
        }

        $this->updateCacheStats('miss');
        return null;
    }

    /**
     * Очищает кэш по тегам
     */
    public function clearByTags(array $tags): bool
    {
        try {
            if (Cache::supportsTags()) {
                Cache::tags($tags)->flush();
                Log::info('Page cache cleared by tags', ['tags' => $tags]);
                return true;
            } else {
                // Для драйверов без поддержки тегов очищаем весь кэш страниц
                return $this->clearAll();
            }
        } catch (\Exception $e) {
            Log::error('Failed to clear page cache by tags', [
                'tags' => $tags,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Очищает весь кэш страниц
     */
    public function clearAll(): bool
    {
        try {
            if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
                $redis = Cache::getStore()->getRedis();
                $keys = $redis->keys(self::CACHE_PREFIX . '*');
                if (!empty($keys)) {
                    $redis->del(...$keys);
                }
            } else {
                // Для других драйверов пытаемся очистить по известным ключам
                $this->clearByPrefix(self::CACHE_PREFIX);
            }
            
            Log::info('All page cache cleared');
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to clear all page cache', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Очищает кэш для конкретной страницы
     */
    public function clearPage(string $url, ?string $authStatus = null): bool
    {
        try {
            $config = $this->getPageConfig($url);
            
            // Создаем ключи для очистки
            $keyComponents = [
                'url' => $url,
                'query' => '',
                'lang' => 'ru',
            ];

            if ($config['vary_by_auth']) {
                if ($authStatus) {
                    $keyComponents['auth'] = $authStatus;
                } else {
                    // Очищаем для всех статусов авторизации
                    $authStatuses = ['guest', 'user_*'];
                    foreach ($authStatuses as $status) {
                        $keyComponents['auth'] = $status;
                        $cacheKey = self::CACHE_PREFIX . md5(serialize($keyComponents));
                        Cache::forget($cacheKey);
                    }
                    return true;
                }
            }

            $cacheKey = self::CACHE_PREFIX . md5(serialize($keyComponents));
            Cache::forget($cacheKey);
            
            Log::info('Page cache cleared', ['url' => $url, 'auth' => $authStatus]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to clear page cache', [
                'url' => $url,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Получает статистику кэша
     */
    public function getStats(): array
    {
        $stats = Cache::get(self::STATS_PREFIX . 'counters', [
            'hits_read' => 0,
            'hits_write' => 0,
            'misses' => 0,
            'started_at' => now()->timestamp,
        ]);

        $hitRate = $stats['hits_read'] + $stats['misses'] > 0 
            ? round(($stats['hits_read'] / ($stats['hits_read'] + $stats['misses'])) * 100, 2)
            : 0;

        return [
            'driver' => config('cache.default'),
            'prefix' => self::CACHE_PREFIX,
            'hit_rate' => $hitRate . '%',
            'total_reads' => $stats['hits_read'],
            'total_writes' => $stats['hits_write'],
            'total_misses' => $stats['misses'],
            'started_at' => date('Y-m-d H:i:s', $stats['started_at']),
            'configs' => self::PAGE_CONFIGS,
        ];
    }

    /**
     * Сбрасывает статистику кэша
     */
    public function resetStats(): void
    {
        Cache::forget(self::STATS_PREFIX . 'counters');
    }

    /**
     * Получает список кэшированных страниц (для Redis)
     */
    public function getCachedPages(int $limit = 50): array
    {
        try {
            if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
                $redis = Cache::getStore()->getRedis();
                $keys = $redis->keys(self::CACHE_PREFIX . '*');
                
                $pages = [];
                foreach (array_slice($keys, 0, $limit) as $key) {
                    $data = $redis->get($key);
                    if ($data) {
                        $decoded = unserialize($data);
                        if (is_array($decoded) && isset($decoded['cached_at'])) {
                            $pages[] = [
                                'key' => str_replace(self::CACHE_PREFIX, '', $key),
                                'cached_at' => date('Y-m-d H:i:s', $decoded['cached_at']),
                                'size' => strlen($data),
                            ];
                        }
                    }
                }
                
                return $pages;
            }
        } catch (\Exception $e) {
            Log::error('Failed to get cached pages list', ['error' => $e->getMessage()]);
        }

        return [];
    }

    /**
     * Определяет статус авторизации
     */
    private function getAuthStatus(Request $request): string
    {
        $token = $request->cookie('auth_token') 
               ?? $request->session()->get('auth_token')
               ?? ($_COOKIE['auth_token'] ?? null);

        if (!$token) {
            return 'guest';
        }

        try {
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            if ($accessToken && !$accessToken->expires_at?->isPast()) {
                return 'user_' . md5((string) $accessToken->tokenable_id);
            }
        } catch (\Exception $e) {
            Log::warning('Failed to verify auth token for cache', ['error' => $e->getMessage()]);
        }

        return 'guest';
    }

    /**
     * Обновляет статистику кэша
     */
    private function updateCacheStats(string $type): void
    {
        try {
            $stats = Cache::get(self::STATS_PREFIX . 'counters', [
                'hits_read' => 0,
                'hits_write' => 0,
                'misses' => 0,
                'started_at' => now()->timestamp,
            ]);

            $field = match($type) {
                'hit_read' => 'hits_read',
                'hit_write' => 'hits_write',
                'miss' => 'misses',
                default => null,
            };

            if ($field) {
                $stats[$field]++;
                Cache::put(self::STATS_PREFIX . 'counters', $stats, now()->addDays(30));
            }
        } catch (\Exception $e) {
            // Игнорируем ошибки статистики, чтобы не ломать основной функционал
        }
    }

    /**
     * Очищает кэш по префиксу (для драйверов без поддержки тегов)
     */
    private function clearByPrefix(string $prefix): void
    {
        // Для базовых драйверов без advanced возможностей
        // Можно расширить в зависимости от используемого драйвера кэша
        if (method_exists(Cache::getStore(), 'flush')) {
            Cache::getStore()->flush();
        }
    }
}
