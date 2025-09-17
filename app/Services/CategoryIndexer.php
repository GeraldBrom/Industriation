<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CategoryIndexer
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('categories');
    }

    /**
     * Создать индекс категорий
     */
    public function createIndex(): bool
    {
        $settings = config('elasticsearch.indices.categories');

        if ($this->elasticsearch->indexExists($this->indexName)) {
            Log::info("Index {$this->indexName} already exists");
            return true;
        }

        return $this->elasticsearch->createIndex($this->indexName, $settings);
    }

    /**
     * Пересоздать индекс категорий
     */
    public function recreateIndex(): bool
    {
        $this->elasticsearch->deleteIndex($this->indexName);
        return $this->createIndex();
    }

    /**
     * Индексировать одну категорию
     */
    public function indexCategory(Category $category): bool
    {
        $document = $this->prepareCategoryDocument($category);
        return $this->elasticsearch->indexDocument($this->indexName, (string)$category->id, $document);
    }

    /**
     * Индексировать категории массово
     */
    public function bulkIndexCategories(Collection $categories): bool
    {
        $startTime = microtime(true);
        $documents = [];
        $errors = 0;

        foreach ($categories as $category) {
            try {
                $document = $this->prepareCategoryDocument($category);
                if (!empty($document)) {
                    $documents[$category->id] = $document;
                }
            } catch (\Exception $e) {
                Log::error("Failed to prepare document for category {$category->id}: " . $e->getMessage());
                $errors++;

                // Создаем минимальный документ для проблемной категории
                $documents[$category->id] = [
                    'id' => $category->id,
                    'name' => $this->sanitizeString($category->name ?? 'Category ' . $category->id),
                    'slug' => $this->sanitizeString($category->slug ?? ''),
                    'description' => '',
                    'is_active' => (bool)($category->is_active ?? false),
                    'is_featured' => (bool)($category->is_featured ?? false),
                    'created_at' => $category->created_at?->toISOString(),
                    'updated_at' => $category->updated_at?->toISOString(),
                    'suggest' => [
                        'input' => [$this->sanitizeString($category->name ?? 'category_' . $category->id)]
                    ]
                ];
            }
        }

        if (empty($documents)) {
            Log::warning("No documents to index in batch");
            return false;
        }

        $result = $this->elasticsearch->bulkIndex($this->indexName, $documents);

        $totalTime = round((microtime(true) - $startTime) * 1000, 2);

        if ($totalTime > 1000) {
            Log::info("Bulk index performance: Total={$totalTime}ms, Categories=" . count($categories));
        }

        if ($errors > 0) {
            Log::warning("Bulk indexing completed with {$errors} document preparation errors");
        }

        return $result;
    }

    /**
     * Индексировать все категории
     */
    public function indexAllCategories(int $batchSize = 500): bool
    {
        $totalCategories = Category::where('is_active', true)->count();
        $processed = 0;
        $success = true;

        Log::info("Starting to index {$totalCategories} categories in batches of {$batchSize}");

        Category::where('is_active', true)
            ->with(['parent', 'children'])
            ->chunk($batchSize, function (Collection $categories) use (&$processed, &$success, $totalCategories) {
                if (!$this->bulkIndexCategories($categories)) {
                    $success = false;
                    Log::error("Failed to index batch starting from category ID: " . $categories->first()->id);
                    return false;
                }

                $processed += $categories->count();
                Log::info("Indexed {$processed}/{$totalCategories} categories");

                return true;
            });

        if ($success) {
            $this->elasticsearch->refreshIndex($this->indexName);
            Log::info("Successfully indexed all {$processed} categories");
        }

        return $success;
    }

    /**
     * Удалить категорию из индекса
     */
    public function deleteCategory(int $categoryId): bool
    {
        return $this->elasticsearch->deleteDocument($this->indexName, (string)$categoryId);
    }

    /**
     * Подготовить документ категории для индексации
     */
    private function prepareCategoryDocument(Category $category): array
    {
        try {
            // Загружаем связанные данные если они не загружены
            $this->loadCategoryRelations($category);

            $name = $this->sanitizeString($category->name ?? '');
            $description = $this->sanitizeString($category->description ?? '');
            $slug = $this->sanitizeString($category->slug ?? '');

            $document = [
                'id' => $category->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'is_active' => (bool)($category->is_active ?? false),
                'is_featured' => (bool)($category->is_featured ?? false),
                'status' => (bool)($category->status ?? false),
                'sort_order' => (int)($category->sort_order ?? 0),
                'external_category_id' => $category->external_category_id,
                'created_at' => $category->created_at?->toISOString(),
                'updated_at' => $category->updated_at?->toISOString(),

                // Иерархия категорий
                'parent_id' => $category->parent_id,
                'level' => $this->calculateCategoryLevel($category),
                'path' => $this->getCategoryPath($category),
                'full_path' => $this->getCategoryFullPath($category),

                // Изображения
                'image' => $this->sanitizeString($category->image ?? ''),
                'main_image' => $this->sanitizeString($category->main_image ?? ''),

                // SEO поля
                'meta_title' => $this->sanitizeString($category->meta_title ?? ''),
                'meta_description' => $this->sanitizeString($category->meta_description ?? ''),
                'meta_keywords' => $this->sanitizeString($category->meta_keywords ?? ''),

                // Количество товаров в категории
                'products_count' => $this->getCategoryProductsCount($category),

                // Поисковые теги
                'search_tags' => $this->generateSearchTags($category),
            ];

            // Добавляем информацию о родительской категории
            if ($category->parent) {
                $document['parent'] = [
                    'id' => $category->parent->id,
                    'name' => $this->sanitizeString($category->parent->name ?? ''),
                    'slug' => $this->sanitizeString($category->parent->slug ?? ''),
                ];
            }

            // Добавляем информацию о дочерних категориях
            if ($category->children->isNotEmpty()) {
                $document['children'] = $category->children->map(function ($child) {
                    return [
                        'id' => $child->id,
                        'name' => $this->sanitizeString($child->name ?? ''),
                        'slug' => $this->sanitizeString($child->slug ?? ''),
                        'is_active' => (bool)($child->is_active ?? false),
                    ];
                })->toArray();
            }

            // Матрица атрибутов
            $document['attribute_matrix'] = $category->getAttributeMatrix();
            $document['has_attribute_matrix'] = !empty($category->getAttributeMatrix());

            // Подготавливаем данные для автодополнения
            $suggestions = [];

            if (!empty($name)) {
                $suggestions[] = $name;
                // Разбиваем название на слова для лучшего автодополнения
                $words = explode(' ', $name);
                foreach ($words as $word) {
                    $word = trim($word);
                    if (strlen($word) > 2) {
                        $suggestions[] = $word;
                    }
                }
            }

            $document['suggest'] = [
                'input' => array_values(array_unique(array_filter($suggestions)))
            ];

            return $document;

        } catch (\Exception $e) {
            Log::error("Error preparing category document for ID {$category->id}: " . $e->getMessage());

            // Возвращаем минимальный документ в случае ошибки
            return [
                'id' => $category->id,
                'name' => $this->sanitizeString($category->name ?? ''),
                'slug' => $this->sanitizeString($category->slug ?? ''),
                'description' => '',
                'is_active' => (bool)($category->is_active ?? false),
                'is_featured' => false,
                'created_at' => $category->created_at?->toISOString(),
                'updated_at' => $category->updated_at?->toISOString(),
                'suggest' => [
                    'input' => [$this->sanitizeString($category->name ?? '')]
                ]
            ];
        }
    }

    /**
     * Получить статистику индекса
     */
    public function getIndexStats(): array
    {
        return $this->elasticsearch->getIndexStats($this->indexName);
    }

    /**
     * Проверить существование индекса
     */
    public function indexExists(): bool
    {
        return $this->elasticsearch->indexExists($this->indexName);
    }

    /**
     * Обновить индекс (refresh)
     */
    public function refreshIndex(): bool
    {
        return $this->elasticsearch->refreshIndex($this->indexName);
    }

    /**
     * Очистить и подготовить строку для индексации
     */
    private function sanitizeString(?string $value): string
    {
        if (empty($value)) {
            return '';
        }

        // Удаляем управляющие символы и лишние пробелы
        $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
        $value = preg_replace('/\s+/', ' ', $value);
        $value = trim($value);

        // Ограничиваем длину строки
        if (strlen($value) > 32766) {
            $value = substr($value, 0, 32766);
        }

        return $value;
    }

    /**
     * Загрузить необходимые связи для категории
     */
    private function loadCategoryRelations(Category $category): void
    {
        $relationsToLoad = [];

        if (!$category->relationLoaded('parent')) {
            $relationsToLoad[] = 'parent';
        }
        if (!$category->relationLoaded('children')) {
            $relationsToLoad[] = 'children';
        }

        if (!empty($relationsToLoad)) {
            $category->load($relationsToLoad);
        }
    }

    /**
     * Вычислить уровень категории в иерархии
     */
    private function calculateCategoryLevel(Category $category): int
    {
        $level = 0;
        $current = $category;

        while ($current->parent) {
            $level++;
            $current = $current->parent;

            // Защита от бесконечной рекурсии
            if ($level > 10) {
                break;
            }
        }

        return $level;
    }

    /**
     * Получить путь категории (ID родителей)
     */
    private function getCategoryPath(Category $category): array
    {
        $path = [];
        $current = $category;

        while ($current->parent) {
            $path[] = $current->parent->id;
            $current = $current->parent;

            // Защита от бесконечной рекурсии
            if (count($path) > 10) {
                break;
            }
        }

        return array_reverse($path);
    }

    /**
     * Получить полный путь категории (названия)
     */
    private function getCategoryFullPath(Category $category): string
    {
        $pathNames = [];
        $current = $category;

        // Добавляем текущую категорию
        $pathNames[] = $this->sanitizeString($current->name ?? '');

        while ($current->parent) {
            $pathNames[] = $this->sanitizeString($current->parent->name ?? '');
            $current = $current->parent;

            // Защита от бесконечной рекурсии
            if (count($pathNames) > 10) {
                break;
            }
        }

        return implode(' > ', array_reverse($pathNames));
    }

    /**
     * Получить количество товаров в категории
     */
    private function getCategoryProductsCount(Category $category): int
    {
        try {
            return $category->products()->where('is_active', true)->count();
        } catch (\Exception $e) {
            Log::warning("Failed to get products count for category {$category->id}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Сгенерировать поисковые теги
     */
    private function generateSearchTags(Category $category): string
    {
        $tags = [];

        // Добавляем ключевые слова из названия
        if (!empty($category->name)) {
            $nameWords = explode(' ', strtolower($category->name));
            $tags = array_merge($tags, array_filter($nameWords, fn($word) => strlen($word) > 2));
        }

        // Добавляем слова из описания
        if (!empty($category->description)) {
            $descWords = explode(' ', strtolower($category->description));
            $descWords = array_slice($descWords, 0, 10); // Берем только первые 10 слов
            $tags = array_merge($tags, array_filter($descWords, fn($word) => strlen($word) > 2));
        }

        // Добавляем родительскую категорию
        if ($category->parent && !empty($category->parent->name)) {
            $tags[] = strtolower($category->parent->name);
        }

        return implode(' ', array_unique(array_filter($tags)));
    }
}