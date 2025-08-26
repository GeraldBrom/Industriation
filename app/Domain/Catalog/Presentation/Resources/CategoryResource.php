<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Resources;

use App\Domain\Catalog\Domain\Entities\Category;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray($request): array
    {
        $category = $this->resource;

        // Handle both domain entities and Eloquent models
        if ($category instanceof Category) {
            // Domain entity
            return [
                'id' => $category->getId()->getValue(),
                'name' => $category->getName(),
                'slug' => $category->getSlug()->getValue(),
                'description' => $category->getDescription(),
                'parent_id' => $category->getParentId(),
                'is_active' => $category->isActive(),
                'is_featured' => false,
                'sort_order' => $category->getSortOrder(),
                'meta_title' => $category->getMetaTitle(),
                'meta_description' => $category->getMetaDescription(),
                'main_image' => $category->getImage(),
                'created_at' => $category->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
                'updated_at' => $category->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
        } else {
            // Eloquent model
            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
                'is_active' => $category->is_active,
                'is_featured' => $category->is_featured ?? false,
                'sort_order' => $category->sort_order ?? 0,
                'meta_title' => $category->meta_title,
                'meta_description' => $category->meta_description,
                'main_image' => $category->main_image,
                'attribute_matrix' => $category->attribute_matrix,
                'created_at' => $category->created_at?->format('Y-m-d\TH:i:s\Z'),
                'updated_at' => $category->updated_at?->format('Y-m-d\TH:i:s\Z'),
            ];
        }
    }
}
