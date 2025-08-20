<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Category;
use Exception;

class ProcessCategoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $eventData;
    protected string $eventType;
    protected bool $quiet;
    protected bool $summaryOnly;

    public function __construct(array $eventData, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->eventData = $eventData;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    public function handle(): void
    {
        try {
            if (!$this->validateEventData()) {
                Log::warning('Invalid category event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData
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
                        'data' => $this->eventData
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Category job processing error', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
                'error' => $e->getMessage()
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
            if (!$this->quiet) {
                Log::info("Category already exists, updating instead", ['id' => $categoryId]);
            }
            $this->handleCategoryUpdated();
            return;
        }

        // Создаем новую категорию
        $category = new Category();
        $this->fillCategoryData($category, $categoryData);
        $category->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Category created", [
                'id' => $category->id,
                'name' => $category->name
            ]);
        }
    }

    protected function handleCategoryUpdated(): void
    {
        $categoryData = $this->getCategoryData();
        $categoryId = $categoryData['id'];
        
        $category = Category::find($categoryId);
        if (!$category) {
            if (!$this->quiet) {
                Log::info("Category not found, creating new one", ['id' => $categoryId]);
            }
            $this->handleCategoryCreated();
            return;
        }

        $this->fillCategoryData($category, $categoryData);
        $category->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Category updated", [
                'id' => $category->id,
                'name' => $category->name
            ]);
        }
    }

    protected function handleCategoryDeleted(): void
    {
        $categoryData = $this->getCategoryData();
        $categoryId = $categoryData['id'];
        
        $category = Category::find($categoryId);
        if (!$category) {
            if (!$this->quiet) {
                Log::info("Category not found for deletion", ['id' => $categoryId]);
            }
            return;
        }

        $category->delete();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Category deleted", [
                'id' => $categoryId,
                'name' => $category->name
            ]);
        }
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
                'name' => $category['name'] ?? null,
                'slug' => $category['slug'] ?? null,
                'description' => $category['description'] ?? null,
                'parent_id' => $category['parent_cat_id'] ?? $category['parent_id'] ?? null,
                'sort_order' => $category['order'] ?? $category['sort_order'] ?? 0,
                'is_active' => !($category['is_banned'] ?? false),
                'meta_title' => $category['meta_title'] ?? null,
                'meta_description' => $category['meta_description'] ?? null,
                'meta_keywords' => $category['meta_keywords'] ?? null,
                'created_at' => $category['created_at'] ?? null,
                'updated_at' => $category['updated_at'] ?? null,
            ];
        }
        
        // Fallback для старой структуры данных
        return $this->eventData;
    }

    protected function fillCategoryData(Category $category, array $categoryData = null): void
    {
        // Используем переданные данные или извлекаем сами
        $data = $categoryData ?? $this->getCategoryData();
        
        $category->id = $data['id'];
        $category->name = $data['name'];
        
        if (isset($data['slug']) && !empty($data['slug'])) {
            $category->slug = $data['slug'];
        } else {
            // Генерируем slug из названия если он не указан
            $category->slug = $this->generateSlug($data['name'], $data['id']);
        }
        
        if (isset($data['description'])) {
            $category->description = $data['description'];
        }
        
        if (isset($data['parent_id'])) {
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
            $category->attribute_matrix = is_array($data['attribute_matrix']) 
                ? json_encode($data['attribute_matrix'])
                : $data['attribute_matrix'];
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
        // Простая транслитерация и генерация slug
        $slug = str_replace(' ', '-', strtolower(trim($name)));
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Если slug получился пустым, используем ID
        if (empty($slug)) {
            $slug = "category-{$id}";
        }
        
        // Добавляем ID для уникальности
        return "{$slug}-{$id}";
    }
}