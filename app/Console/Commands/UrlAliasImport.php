<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UrlAliasImport extends Command
{
    protected $signature = 'url_alias_import';

    protected $description = 'Импорт URL алиасов из удалённой БД (selectel) oc_url_alias → url_aliases';

    public function handle()
    {
        // Устанавливаем ограничение памяти в 5GB
        ini_set('memory_limit', '3G');
        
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

            $remote->table('oc_url_alias')
                ->select($select)
                ->where('query', 'LIKE', 'product_id=%')
                ->orderBy('query')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed, &$totalSkipped) {
                    if ($rows->isEmpty()) {
                        return false;
                    }

                    $prepared = [];
                    foreach ($rows as $row) {
                        // Извлекаем product_id из query (формат: "product_id=139243")
                        if (preg_match('/product_id=(\d+)/', $row->query, $matches)) {
                            $productId = (int) $matches[1];
                            
                            // Пропускаем записи с некорректным product_id
                            if ($productId <= 0) {
                                $totalSkipped++;
                                continue;
                            }

                            $prepared[] = [
                                'product_id' => $productId,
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
                    $this->info("URL алиасы: обработано {$totalProcessed}, пропущено {$totalSkipped}");
                });

            $this->info("Импорт URL алиасов завершён. Обработано: {$totalProcessed}, пропущено: {$totalSkipped}");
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
}
