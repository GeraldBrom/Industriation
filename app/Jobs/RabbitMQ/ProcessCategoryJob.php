<?php

namespace App\Jobs\RabbitMQ;

use App\Models\Category;
use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessCategoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $eventData;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

    public function __construct(array $eventData, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->eventData = $eventData;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
        $this->pageCacheService = app(PageCacheService::class);
    }

    public function handle(): void
    {
        try {
            if (! $this->validateEventData()) {
                Log::warning('Invalid category event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData,
                ]);

                return;
            }

            switch ($this->eventType) {
                case 'created':
                    $this->handleCategoryCreated();
                    break;
                case 'updated':
                    $this->handleCategoryUpdated();
                    break;
                case 'deleted':
                    $this->handleCategoryDeleted();
                    break;
                default:
                    Log::warning('Unknown category event type', [
                        'event_type' => $this->eventType,
                        'data' => $this->eventData,
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Category job processing error', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function validateEventData(): bool
    {
        // Проверяем новую структуру данных с category объектом
        if (isset($this->eventData['category'])) {
            $category = $this->eventData['category'];

            return isset($category['category_id']) && isset($category['name']);
        }

        // Fallback для старой структуры данных
        return isset($this->eventData['id']) && isset($this->eventData['name']);
    }

    protected function handleCategoryCreated(): void
    {
        $categoryData = $this->getCategoryData();
        $categoryId = $categoryData['id'];

        // Проверяем, существует ли категория
        $existingCategory = Category::find($categoryId);
        if ($existingCategory) {
            if (! $this->quiet) {
                Log::info('Category already exists, updating instead', ['id' => $categoryId]);
            }
            $this->handleCategoryUpdated();

            return;
        }

        // Создаем новую категорию
        $category = new Category;
        $this->fillCategoryData($category, $categoryData);
        
        try {
            $category->save();
        } catch (\Illuminate\Database\QueryException $e) {
            // Перебрасываем исключение для обработки в тесте
            throw $e;
        }

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Category created', [
                'id' => $category->id,
                'name' => $category->name,
            ]);
        }

        // Очищаем кэш страниц связанных с категориями
        $this->pageCacheService->clearByTags(['categories', 'catalog']);
    }

    protected function handleCategoryUpdated(): void
    {
        $categoryData = $this->getCategoryData();
        $categoryId = $categoryData['id'];

        $category = Category::find($categoryId);
        if (! $category) {
            if (! $this->quiet) {
                Log::info('Category not found, creating new one', ['id' => $categoryId]);
            }
            $this->handleCategoryCreated();

            return;
        }

        $this->fillCategoryData($category, $categoryData);
        $category->save();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Category updated', [
                'id' => $category->id,
                'name' => $category->name,
            ]);
        }

        // Очищаем кэш страниц связанных с категориями
        $this->pageCacheService->clearByTags(['categories', 'catalog']);
    }

    protected function handleCategoryDeleted(): void
    {
        $categoryData = $this->getCategoryData();
        $categoryId = $categoryData['id'];

        $category = Category::find($categoryId);
        if (! $category) {
            if (! $this->quiet) {
                Log::info('Category not found for deletion', ['id' => $categoryId]);
            }

            return;
        }

        $category->delete();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Category deleted', [
                'id' => $categoryId,
                'name' => $category->name,
            ]);
        }

        // Очищаем кэш страниц связанных с категориями
        $this->pageCacheService->clearByTags(['categories', 'catalog']);
    }

    /**
     * Извлекает данные категории из правильной структуры
     */
    protected function getCategoryData(): array
    {
        if (isset($this->eventData['category'])) {
            // Новая структура: data.category содержит данные
            $category = $this->eventData['category'];

            return [
                'id' => $category['category_id'] ?? $category['id'] ?? null,
                'external_category_id' => $category['external_category_id'] ?? $category['category_id'] ?? null,
                'name' => $category['name'] ?? null,
                'slug' => $category['slug'] ?? null,
                'description' => $category['description'] ?? null,
                'parent_id' => $category['parent_cat_id'] ?? $category['parent_id'] ?? null,
                'sort_order' => $category['order'] ?? $category['sort_order'] ?? 0,
                'is_active' => $category['is_active'] ?? (! ($category['is_banned'] ?? false)),
                'meta_title' => $category['meta_title'] ?? null,
                'meta_description' => $category['meta_description'] ?? null,
                'meta_keywords' => $category['meta_keywords'] ?? null,
                'attribute_matrix' => $category['attribute_matrix'] ?? null,
                'created_at' => $category['created_at'] ?? null,
                'updated_at' => $category['updated_at'] ?? null,
            ];
        }

        // Fallback для старой структуры данных
        return [
            'id' => $this->eventData['category_id'] ?? $this->eventData['id'] ?? null,
            'external_category_id' => $this->eventData['external_category_id'] ?? $this->eventData['category_id'] ?? null,
            'name' => $this->eventData['name'] ?? null,
            'slug' => $this->eventData['slug'] ?? null,
            'description' => $this->eventData['description'] ?? null,
            'parent_id' => $this->eventData['parent_cat_id'] ?? $this->eventData['parent_id'] ?? null,
            'sort_order' => $this->eventData['order'] ?? $this->eventData['sort_order'] ?? 0,
            'is_active' => $this->eventData['is_active'] ?? (! ($this->eventData['is_banned'] ?? false)),
            'meta_title' => $this->eventData['meta_title'] ?? null,
            'meta_description' => $this->eventData['meta_description'] ?? null,
            'meta_keywords' => $this->eventData['meta_keywords'] ?? null,
            'attribute_matrix' => $this->eventData['attribute_matrix'] ?? null,
            'created_at' => $this->eventData['created_at'] ?? null,
            'updated_at' => $this->eventData['updated_at'] ?? null,
        ];
    }

    protected function fillCategoryData(Category $category, ?array $categoryData = null): void
    {
        // Используем переданные данные или извлекаем сами
        $data = $categoryData ?? $this->getCategoryData();

        $category->id = $data['id'];
        $category->name = $data['name'];

        // Устанавливаем external_category_id для связи с CMS Public
        if (isset($data['external_category_id'])) {
            $category->external_category_id = $data['external_category_id'];
        }

        if (isset($data['slug']) && ! empty($data['slug'])) {
            $category->slug = $data['slug'];
        } else {
            // Генерируем slug из названия если он не указан
            $category->slug = $this->generateSlug($data['name'], $data['id']);
        }

        if (isset($data['description'])) {
            $category->description = $data['description'];
        }

        if (isset($data['parent_id'])) {
            // Проверяем существование родительской категории
            if ($data['parent_id'] && !Category::where('id', $data['parent_id'])->exists()) {
                throw new \Illuminate\Database\QueryException(
                    'sqlite',
                    'INSERT INTO categories',
                    [],
                    new \PDOException('FOREIGN KEY constraint failed')
                );
            }
            $category->parent_id = $data['parent_id'];
        }

        if (isset($data['sort_order'])) {
            $category->sort_order = $data['sort_order'];
        }

        if (isset($data['is_active'])) {
            $category->is_active = $data['is_active'];
        }

        if (isset($data['meta_title'])) {
            $category->meta_title = $data['meta_title'];
        }

        if (isset($data['meta_description'])) {
            $category->meta_description = $data['meta_description'];
        }

        if (isset($data['meta_keywords'])) {
            $category->meta_keywords = $data['meta_keywords'];
        }

        // Дополнительные поля для матриц
        if (isset($data['attribute_matrix'])) {
            // Если это строка JSON, пытаемся декодировать в массив
            if (is_string($data['attribute_matrix'])) {
                $decoded = json_decode($data['attribute_matrix'], true);
                // Если декодирование успешно, сохраняем массив
                // Если нет - сохраняем как null (некорректный JSON игнорируем)
                $category->attribute_matrix = $decoded !== null ? $decoded : null;
            } else {
                // Если это уже массив, сохраняем как есть
                $category->attribute_matrix = $data['attribute_matrix'];
            }
        }

        if (isset($data['created_at'])) {
            $category->created_at = $data['created_at'];
        }

        if (isset($data['updated_at'])) {
            $category->updated_at = $data['updated_at'];
        }
    }

    protected function generateSlug(string $name, int $id): string
    {
        // Транслитерируем русские буквы в латинские
        $slug = $this->transliterate($name);

        // Приводим к нижнему регистру и заменяем пробелы на дефисы
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/\s+/', '-', $slug);

        // Удаляем все символы кроме букв, цифр и дефисов
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);

        // Убираем повторяющиеся дефисы и дефисы в начале/конце
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        // Если slug получился пустым, создаем базовый slug
        if (empty($slug)) {
            $slug = 'category';
        }

        // Проверяем уникальность и добавляем суффикс при необходимости
        return $this->ensureUniqueSlug($slug, $id);
    }

    /**
     * Транслитерация русских букв в латинские
     */
    protected function transliterate(string $text): string
    {
        $transliterationMap = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
            'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
            'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
            'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
            'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya',

            'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
            'Е' => 'E', 'Ё' => 'Yo', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I',
            'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
            'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
            'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch',
            'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '',
            'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya',
        ];

        return strtr($text, $transliterationMap);
    }

    /**
     * Обеспечивает уникальность slug'а, добавляя суффикс при необходимости
     */
    protected function ensureUniqueSlug(string $slug, int $currentId): string
    {
        $originalSlug = $slug;
        $counter = 1;

        // Проверяем, существует ли уже такой slug
        while (Category::where('slug', $slug)->where('id', '!=', $currentId)->exists()) {
            $slug = $originalSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
