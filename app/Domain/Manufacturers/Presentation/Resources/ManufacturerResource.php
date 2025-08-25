<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Presentation\Resources;

use App\Domain\Manufacturers\Domain\Entities\Manufacturer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ManufacturerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Manufacturer $manufacturer */
        $manufacturer = $this->resource;

        return [
            'id' => $manufacturer->getId()->getValue(),
            'name' => $manufacturer->getName()->getValue(),
            'slug' => $manufacturer->getSlug()->getValue(),
            'description' => $manufacturer->getDescription(),
            'image' => $manufacturer->getImage(),
            'is_active' => $manufacturer->isActive(),
            'is_featured' => $manufacturer->isFeatured(),
            'sort_order' => $manufacturer->getSortOrder(),
            'country_id' => $manufacturer->getCountryId(),
            'created_at' => $manufacturer->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $manufacturer->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}



