<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UrlAliasImport extends Command
{
    protected $signature = 'url_alias_import {--compare : Сравнить keyword из url_aliases со slug из products}';

    protected $description = 'Импорт URL алиасов из удалённой БД (selectel) oc_url_alias → url_aliases';

    public function handle()
    {
        // Устанавливаем ограничение памяти в 5GB
        ini_set('memory_limit', '3G');
        
        if ($this->option('compare')) {
            $this->info('Запуск сравнения keyword из url_aliases со slug из products');
            $this->newLine();
            
            $this->compareKeywordsWithSlugs();
            
            return self::SUCCESS;
        }
        
        $this->info('Старт импорта URL алиасов из удалённой БД (selectel)');
        $this->newLine();

        $this->importUrlAliases();

        return self::SUCCESS;
    }

    private function importUrlAliases()
    {
        $this->info('Импорт URL алиасов из oc_url_alias → url_aliases');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля из oc_url_alias
        $select = [
            'query',
            'keyword',
        ];

        $chunkSize = 2000;
        $totalProcessed = 0;
        $totalSkipped = 0;
        $totalNotFound = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Сначала проверим количество записей
            $count = $remote->table('oc_url_alias')
                ->where('query', 'LIKE', 'product_id=%')
                ->count();
            $this->info("Найдено записей в oc_url_alias с product_id: {$count}");
            
            if ($count == 0) {
                $this->info("Записи с product_id не найдены, завершаем импорт");
                return;
            }

            // Создаем индекс соответствия ind_product_id => id из локальной таблицы products
            $this->info("Создание индекса соответствия ind_product_id => id из таблицы products...");
            $productIdMapping = $local->table('products')
                ->whereNotNull('ind_product_id')
                ->pluck('id', 'ind_product_id')
                ->toArray();
            $this->info("Создан индекс для " . count($productIdMapping) . " продуктов");

            $remote->table('oc_url_alias')
                ->select($select)
                ->where('query', 'LIKE', 'product_id=%')
                ->orderBy('query')
                ->chunk($chunkSize, function ($rows) use ($local, $now, $productIdMapping, &$totalProcessed, &$totalSkipped, &$totalNotFound) {
                    if ($rows->isEmpty()) {
                        return false;
                    }

                    $prepared = [];
                    foreach ($rows as $row) {
                        // Извлекаем product_id из query (формат: "product_id=139243")
                        if (preg_match('/product_id=(\d+)/', $row->query, $matches)) {
                            $remoteProductId = (int) $matches[1];
                            
                            // Пропускаем записи с некорректным product_id
                            if ($remoteProductId <= 0) {
                                $totalSkipped++;
                                continue;
                            }

                            // Ищем соответствующий локальный product_id по ind_product_id
                            $localProductId = $productIdMapping[$remoteProductId] ?? null;
                            
                            if ($localProductId === null) {
                                // Продукт не найден в локальной таблице, пропускаем
                                $totalNotFound++;
                                continue;
                            }

                            $prepared[] = [
                                'product_id' => $localProductId,
                                'keyword' => $row->keyword,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        } else {
                            $totalSkipped++;
                        }
                    }

                    if (!empty($prepared)) {
                        // Используем upsert для вставки/обновления
                        $local->table('url_aliases')->upsert(
                            $prepared,
                            ['product_id'], // уникальное поле
                            ['keyword', 'updated_at'] // поля для обновления
                        );
                    }

                    $totalProcessed += count($rows);
                    $this->info("URL алиасы: обработано {$totalProcessed}, пропущено {$totalSkipped}, не найдено продуктов {$totalNotFound}");
                });

            $this->info("Импорт URL алиасов завершён. Обработано: {$totalProcessed}, пропущено: {$totalSkipped}, не найдено продуктов: {$totalNotFound}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта URL алиасов: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function compareKeywordsWithSlugs()
    {
        $this->info('Сравнение keyword из url_aliases со slug из products');
        $this->newLine();

        $local = DB::connection();

        try {
            // Получаем данные из url_aliases с product_id
            $urlAliasesData = $local->table('url_aliases')
                ->select('keyword', 'product_id')
                ->whereNotNull('keyword')
                ->where('keyword', '!=', '')
                ->whereNotNull('product_id')
                ->get()
                ->filter(function($item) {
                    return is_string($item->keyword) || is_int($item->keyword);
                });

            // Получаем данные из products с id
            $productsData = $local->table('products')
                ->select('slug', 'id')
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->whereNotNull('id')
                ->get()
                ->filter(function($item) {
                    return is_string($item->slug) || is_int($item->slug);
                });

            // Создаем массивы для быстрого поиска
            $keywords = $urlAliasesData->pluck('keyword')->toArray();
            $slugs = $productsData->pluck('slug')->toArray();

            // Создаем индексы keyword => product_id и slug => id
            $keywordToProductId = $urlAliasesData->pluck('product_id', 'keyword')->toArray();
            $slugToProductId = $productsData->pluck('id', 'slug')->toArray();

            $this->info("Всего keywords в url_aliases: " . count($keywords));
            $this->info("Всего slugs в products: " . count($slugs));
            $this->newLine();

            // Преобразуем в множества для быстрого поиска
            $keywordSet = array_flip($keywords);
            $slugSet = array_flip($slugs);

            // Находим совпадения
            $matches = array_intersect_key($keywordSet, $slugSet);
            $matchCount = count($matches);

            // Находим keywords, которых нет в slugs
            $keywordsNotInSlugs = array_diff_key($keywordSet, $slugSet);
            $keywordsNotInSlugsCount = count($keywordsNotInSlugs);

            // Находим slugs, которых нет в keywords
            $slugsNotInKeywords = array_diff_key($slugSet, $keywordSet);
            $slugsNotInKeywordsCount = count($slugsNotInKeywords);

            // Сравниваем product_id для совпадающих keyword/slug
            $productIdMatches = 0;
            $productIdMismatches = 0;
            $matchingKeywords = array_keys($matches);

            foreach ($matchingKeywords as $keyword) {
                $urlAliasProductId = $keywordToProductId[$keyword] ?? null;
                $productId = $slugToProductId[$keyword] ?? null;

                if ($urlAliasProductId !== null && $productId !== null) {
                    if ($urlAliasProductId == $productId) {
                        $productIdMatches++;
                    } else {
                        $productIdMismatches++;
                    }
                }
            }

            // Выводим статистику
            $this->info('=== СТАТИСТИКА СРАВНЕНИЯ ===');
            $this->info("Совпадений (keyword = slug): {$matchCount}");
            $this->info("Keywords без соответствующих slugs: {$keywordsNotInSlugsCount}");
            $this->info("Slugs без соответствующих keywords: {$slugsNotInKeywordsCount}");
            $this->newLine();

            // Статистика по product_id
            $this->info('=== СРАВНЕНИЕ PRODUCT_ID ДЛЯ СОВПАДАЮЩИХ KEYWORD/SLUG ===');
            $this->info("Совпадений url_aliases.product_id = products.id: {$productIdMatches}");
            $this->info("Несовпадений url_aliases.product_id ≠ products.id: {$productIdMismatches}");
            
            if ($matchCount > 0) {
                $productIdMatchPercent = round(($productIdMatches / $matchCount) * 100, 2);
                $this->info("Процент совпадений product_id: {$productIdMatchPercent}%");
            }
            $this->newLine();

            // Процент совпадений
            $totalKeywords = count($keywords);
            $totalSlugs = count($slugs);
            
            if ($totalKeywords > 0) {
                $keywordMatchPercent = round(($matchCount / $totalKeywords) * 100, 2);
                $this->info("Процент keywords с совпадениями: {$keywordMatchPercent}%");
            }
            
            if ($totalSlugs > 0) {
                $slugMatchPercent = round(($matchCount / $totalSlugs) * 100, 2);
                $this->info("Процент slugs с совпадениями: {$slugMatchPercent}%");
            }

            $this->newLine();
            $this->info('Сравнение завершено успешно');

        } catch (\Throwable $e) {
            $this->error('Ошибка при сравнении: ' . $e->getMessage());
            report($e);
            throw $e;
        }
    }
}
