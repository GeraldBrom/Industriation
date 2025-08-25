<?php

namespace App\Console\Commands;

use App\Models\Manufacturer;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateManufacturerSlugs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manufacturers:generate-slugs {--force : Перезаписать существующие slug\'ы}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Генерирует slug\'ы для производителей на основе их названий';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');
        
        $this->info('Начинаю генерацию slug\'ов для производителей...');

        // Получаем производителей без slug'ов или все, если используется --force
        $query = Manufacturer::query();
        
        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('slug')->orWhere('slug', '');
            });
        }
        
        $manufacturers = $query->get();
        
        if ($manufacturers->isEmpty()) {
            $this->info('Не найдено производителей для обновления slug\'ов.');
            return;
        }

        $this->info("Найдено {$manufacturers->count()} производителей для обновления.");
        
        $progressBar = $this->output->createProgressBar($manufacturers->count());
        $progressBar->start();

        $updated = 0;
        $errors = 0;

        foreach ($manufacturers as $manufacturer) {
            try {
                $baseSlug = Str::slug($manufacturer->name);
                $slug = $this->generateUniqueSlug($baseSlug, $manufacturer->id);
                
                $manufacturer->update(['slug' => $slug]);
                $updated++;
                
            } catch (\Exception $e) {
                $this->error("\nОшибка при обновлении производителя ID {$manufacturer->id}: " . $e->getMessage());
                $errors++;
            }
            
            $progressBar->advance();
        }

        $progressBar->finish();
        
        $this->newLine(2);
        $this->info("Обновление завершено!");
        $this->info("Успешно обновлено: {$updated}");
        
        if ($errors > 0) {
            $this->error("Ошибок: {$errors}");
        }
    }

    /**
     * Генерирует уникальный slug
     */
    private function generateUniqueSlug(string $baseSlug, ?int $excludeId = null): string
    {
        $slug = $baseSlug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Проверяет существование slug'а
     */
    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Manufacturer::where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->exists();
    }
}
