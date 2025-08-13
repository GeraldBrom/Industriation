<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Resources;

use App\Domain\Catalog\Domain\Entities\Category;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Category $category */
        $category = $this->resource;

        return [
            'id' => $category->getId()->getValue(),
            'name' => $category->getName(),
            'slug' => $category->getSlug()->getValue(),
            'description' => $category->getDescription(),
            'parent_id' => $category->getParentId(),
            'is_active' => $category->isActive(),
            'is_featured' => false, // Default value since this field doesn't exist in DB
            'sort_order' => $category->getSortOrder(),
            'meta_title' => $category->getMetaTitle(),
            'meta_description' => $category->getMetaDescription(),
            'main_image' => $category->getImage(),
            'created_at' => $category->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updated_at' => $category->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
} 