<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class SearchQuery extends Model
{
    use HasFactory;

    protected $fillable = [
        'query',
        'search_count',
        'results_count',
        'click_count',
        'user_ip',
        'user_agent',
        'last_searched_at'
    ];

    protected $casts = [
        'last_searched_at' => 'datetime',
        'search_count' => 'integer',
        'results_count' => 'integer',
        'click_count' => 'integer'
    ];

    /**
     * Записать поисковый запрос или обновить существующий
     */
    public static function recordQuery(
        string $query,
        int $resultsCount = 0,
        ?string $userIp = null,
        ?string $userAgent = null
    ): self {
        $normalizedQuery = mb_strtolower(trim($query), 'UTF-8');

        $searchQuery = static::where('query', $normalizedQuery)->first();

        if ($searchQuery) {
            $searchQuery->increment('search_count');
            $searchQuery->update([
                'results_count' => $resultsCount,
                'last_searched_at' => now(),
                'user_ip' => $userIp,
                'user_agent' => $userAgent
            ]);
        } else {
            $searchQuery = static::create([
                'query' => $normalizedQuery,
                'search_count' => 1,
                'results_count' => $resultsCount,
                'click_count' => 0,
                'user_ip' => $userIp,
                'user_agent' => $userAgent,
                'last_searched_at' => now()
            ]);
        }

        return $searchQuery;
    }

    /**
     * Записать клик по результату поиска
     */
    public function recordClick(): void
    {
        $this->increment('click_count');
    }

    /**
     * Получить популярные запросы
     */
    public static function getPopularQueries(int $limit = 10, int $daysPeriod = 30): array
    {
        return static::where('last_searched_at', '>=', Carbon::now()->subDays($daysPeriod))
            ->where('results_count', '>', 0)
            ->orderByDesc('search_count')
            ->limit($limit)
            ->pluck('query')
            ->toArray();
    }

    /**
     * Получить запросы без результатов
     */
    public static function getQueriesWithoutResults(int $limit = 50): array
    {
        return static::where('results_count', 0)
            ->where('search_count', '>=', 2)
            ->orderByDesc('search_count')
            ->limit($limit)
            ->get(['query', 'search_count'])
            ->toArray();
    }

    /**
     * Получить статистику поиска
     */
    public static function getSearchStats(int $daysPeriod = 30): array
    {
        $fromDate = Carbon::now()->subDays($daysPeriod);

        $totalSearches = static::where('last_searched_at', '>=', $fromDate)->sum('search_count');
        $uniqueQueries = static::where('last_searched_at', '>=', $fromDate)->count();
        $successfulSearches = static::where('last_searched_at', '>=', $fromDate)
            ->where('results_count', '>', 0)
            ->sum('search_count');
        $totalClicks = static::where('last_searched_at', '>=', $fromDate)->sum('click_count');

        return [
            'total_searches' => $totalSearches,
            'unique_queries' => $uniqueQueries,
            'successful_searches' => $successfulSearches,
            'success_rate' => $totalSearches > 0 ? round(($successfulSearches / $totalSearches) * 100, 2) : 0,
            'total_clicks' => $totalClicks,
            'click_through_rate' => $successfulSearches > 0 ? round(($totalClicks / $successfulSearches) * 100, 2) : 0,
            'period_days' => $daysPeriod
        ];
    }
}
