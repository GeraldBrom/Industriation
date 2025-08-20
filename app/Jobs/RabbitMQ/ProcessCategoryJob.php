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
        return isset($this->eventData['id']) && 
               isset($this->eventData['name']);
    }

    protected function handleCategoryCreated(): void
    {
        $categoryId = $this->eventData['id'];
        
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
        $this->fillCategoryData($category);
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
        $categoryId = $this->eventData['id'];
        
        $category = Category::find($categoryId);
        if (!$category) {
            if (!$this->quiet) {
                Log::info("Category not found, creating new one", ['id' => $categoryId]);
            }
            $this->handleCategoryCreated();
            return;
        }

        $this->fillCategoryData($category);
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
        $categoryId = $this->eventData['id'];
        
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

    protected function fillCategoryData(Category $category): void
    {
        $category->id = $this->eventData['id'];
        $category->name = $this->eventData['name'];
        
        if (isset($this->eventData['slug'])) {
            $category->slug = $this->eventData['slug'];
        } else {
            // Генерируем slug из названия если он не указан
            $category->slug = $this->generateSlug($this->eventData['name'], $this->eventData['id']);
        }
        
        if (isset($this->eventData['description'])) {
            $category->description = $this->eventData['description'];
        }
        
        if (isset($this->eventData['parent_id'])) {
            $category->parent_id = $this->eventData['parent_id'];
        }
        
        if (isset($this->eventData['sort_order'])) {
            $category->sort_order = $this->eventData['sort_order'];
        }
        
        if (isset($this->eventData['is_active'])) {
            $category->is_active = $this->eventData['is_active'];
        }
        
        if (isset($this->eventData['meta_title'])) {
            $category->meta_title = $this->eventData['meta_title'];
        }
        
        if (isset($this->eventData['meta_description'])) {
            $category->meta_description = $this->eventData['meta_description'];
        }
        
        if (isset($this->eventData['meta_keywords'])) {
            $category->meta_keywords = $this->eventData['meta_keywords'];
        }
        
        // Дополнительные поля для матриц
        if (isset($this->eventData['attribute_matrix'])) {
            $category->attribute_matrix = is_array($this->eventData['attribute_matrix']) 
                ? json_encode($this->eventData['attribute_matrix'])
                : $this->eventData['attribute_matrix'];
        }
        
        if (isset($this->eventData['created_at'])) {
            $category->created_at = $this->eventData['created_at'];
        }
        
        if (isset($this->eventData['updated_at'])) {
            $category->updated_at = $this->eventData['updated_at'];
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