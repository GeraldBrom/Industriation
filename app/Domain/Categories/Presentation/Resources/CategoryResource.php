<?php

declare(strict_types=1);

namespace App\Domain\Categories\Presentation\Resources;

use App\Domain\Categories\Domain\Entities\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Category $category */
        $category = $this->resource;

        return [
            'id' => $category->getId()->getValue(),
            'name' => $category->getName()->getValue(),
            'slug' => $category->getSlug()->getValue(),
            'description' => $category->getDescription(),
            'meta_title' => $category->getMetaTitle(),
            'meta_description' => $category->getMetaDescription(),
            'meta_keywords' => $category->getMetaKeywords(),
            'main_image' => $category->getMainImage(),
            'sort_order' => $category->getSortOrder(),
            'is_active' => $category->isActive(),
            'parent_id' => $category->getParentId()?->getValue(),
            'level' => $category->getLevel(),
            'has_parent' => $category->hasParent(),
            'has_children' => $category->hasChildren(),
            'is_root' => $category->isRoot(),
            'created_at' => $category->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $category->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}

