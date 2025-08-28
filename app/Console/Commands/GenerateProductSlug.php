<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class GenerateProductSlug extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate_product_slug {--force : Перезаписать существующие slug} {--batch=1000 : Размер батча для обработки}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Генерирует slug для товаров на основе поля name (оптимизировано для больших объемов)';

    /**
     * Кэш существующих slug'ов для быстрой проверки
     */
    private array $existingSlugs = [];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Начинаю генерацию slug для товаров...');

        $force = $this->option('force');
        $batchSize = (int) $this->option('batch');
        
        // Получаем общее количество товаров для обработки
        $query = Product::query();
        
        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('slug')->orWhere('slug', '');
            });
        }

        $totalProducts = $query->count();

        if ($totalProducts === 0) {
            $this->info('Нет товаров для обработки.');
            return 0;
        }

        $this->info("Найдено товаров для обработки: {$totalProducts}");
        $this->info("Размер батча: {$batchSize}");

        // Загружаем все существующие slug'ы в память для быстрой проверки
        $this->loadExistingSlugs();

        $progressBar = $this->output->createProgressBar($totalProducts);
        $progressBar->start();

        $processed = 0;
        $errors = 0;

        // Обрабатываем товары батчами
        $query->chunk($batchSize, function ($products) use (&$processed, &$errors, $progressBar) {
            $updates = [];
            
            foreach ($products as $product) {
                try {
                    // Проверяем, что name не пустой
                    if (empty($product->name)) {
                        $this->error("\nТовар ID {$product->id} имеет пустое name, пропускаем");
                        $errors++;
                        $progressBar->advance();
                        continue;
                    }
                    
                    $slug = $this->generateUniqueSlug($product->name, $product->id);
                    
                    // Проверяем, что slug был сгенерирован
                    if (empty($slug)) {
                        $this->error("\nНе удалось сгенерировать slug для товара ID {$product->id} с name: '{$product->name}'");
                        $errors++;
                        $progressBar->advance();
                        continue;
                    }
                    
                    $updates[] = [
                        'id' => $product->id,
                        'slug' => $slug
                    ];
                    
                    // Добавляем новый slug в кэш
                    $this->existingSlugs[$slug] = true;
                    
                    $processed++;
                    
                } catch (\Exception $e) {
                    $this->error("\nОшибка при обработке товара ID {$product->id}: " . $e->getMessage());
                    $errors++;
                }

                $progressBar->advance();
            }

            // Массовое обновление батча
            if (!empty($updates)) {
                $this->batchUpdate($updates);
            }
        });

        $progressBar->finish();

        $this->newLine(2);
        $this->info("Обработка завершена!");
        $this->info("Обработано успешно: {$processed}");
        
        if ($errors > 0) {
            $this->error("Ошибок: {$errors}");
        }

        return 0;
    }

    /**
     * Загружает все существующие slug'ы в память для быстрой проверки
     */
    private function loadExistingSlugs(): void
    {
        $this->info('Загружаю существующие slug\'ы в память...');
        
        $slugs = DB::table('products')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->pluck('slug')
            ->toArray();
            
        $this->existingSlugs = array_flip($slugs);
        
        $this->info('Загружено slug\'ов: ' . count($this->existingSlugs));
    }

    /**
     * Генерирует уникальный slug на основе названия
     */
    private function generateUniqueSlug(string $name, int $excludeId = null): string
    {
        // Очищаем название от лишних пробелов
        $name = trim($name);
        
        if (empty($name)) {
            return '';
        }
        
        $baseSlug = Str::slug($name);
        
        // Если базовый slug пустой, используем fallback
        if (empty($baseSlug)) {
            $baseSlug = 'product-' . $excludeId;
        }

        $slug = $baseSlug;
        $counter = 1;

        // Проверяем уникальность slug через кэш
        while ($this->slugExistsInCache($slug)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Проверяет существование slug в кэше
     */
    private function slugExistsInCache(string $slug): bool
    {
        return isset($this->existingSlugs[$slug]);
    }

    /**
     * Массовое обновление slug'ов
     */
    private function batchUpdate(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        // Используем raw SQL для максимальной производительности
        $cases = [];
        $ids = [];
        
        foreach ($updates as $update) {
            $cases[] = "WHEN {$update['id']} THEN '" . addslashes($update['slug']) . "'";
            $ids[] = $update['id'];
        }
        
        $casesString = implode(' ', $cases);
        $idsString = implode(',', $ids);
        
        DB::statement("
            UPDATE products 
            SET slug = CASE id {$casesString} END,
                updated_at = NOW()
            WHERE id IN ({$idsString})
        ");
    }
}
