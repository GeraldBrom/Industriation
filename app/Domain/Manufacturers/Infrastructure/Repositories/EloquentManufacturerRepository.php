<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Infrastructure\Repositories;

use App\Domain\Manufacturers\Domain\Entities\Manufacturer as DomainManufacturer;
use App\Domain\Manufacturers\Domain\Repositories\ManufacturerRepositoryInterface;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerId;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerName;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerSlug;
use App\Models\Manufacturer as EloquentManufacturer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentManufacturerRepository implements ManufacturerRepositoryInterface
{
    public function findById(ManufacturerId $id): ?DomainManufacturer
    {
        $model = EloquentManufacturer::find($id->getValue());

        return $model ? $this->mapToDomain($model) : null;
    }

    public function findBySlug(string $slug): ?DomainManufacturer
    {
        $model = EloquentManufacturer::where('slug', $slug)->first();

        return $model ? $this->mapToDomain($model) : null;
    }

    public function getAll(
        ?bool $isActive = null,
        ?bool $isFeatured = null,
        ?int $countryId = null,
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
    ): LengthAwarePaginator {
        $query = EloquentManufacturer::query()->ordered();

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }
        if ($isFeatured !== null) {
            $query->where('is_featured', $isFeatured);
        }
        if ($countryId !== null) {
            $query->where('country_id', $countryId);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $paginator->setCollection($paginator->getCollection()->map(fn ($m) => $this->mapToDomain($m)));

        return $paginator;
    }

    public function create(DomainManufacturer $manufacturer): DomainManufacturer
    {
        $model = EloquentManufacturer::create([
            'name' => $manufacturer->getName()->getValue(),
            'slug' => $manufacturer->getSlug()->getValue(),
            'description' => $manufacturer->getDescription(),
            'image' => $manufacturer->getImage(),
            'is_active' => $manufacturer->isActive(),
            'is_featured' => $manufacturer->isFeatured(),
            'sort_order' => $manufacturer->getSortOrder(),
            'country_id' => $manufacturer->getCountryId(),
        ]);

        return $this->mapToDomain($model);
    }

    public function update(DomainManufacturer $manufacturer): DomainManufacturer
    {
        $model = EloquentManufacturer::find($manufacturer->getId()->getValue());
        if (! $model) {
            throw new \InvalidArgumentException('Производитель не найден');
        }

        $model->update([
            'name' => $manufacturer->getName()->getValue(),
            'slug' => $manufacturer->getSlug()->getValue(),
            'description' => $manufacturer->getDescription(),
            'image' => $manufacturer->getImage(),
            'is_active' => $manufacturer->isActive(),
            'is_featured' => $manufacturer->isFeatured(),
            'sort_order' => $manufacturer->getSortOrder(),
            'country_id' => $manufacturer->getCountryId(),
        ]);

        return $this->mapToDomain($model->fresh());
    }

    public function delete(ManufacturerId $id): bool
    {
        $model = EloquentManufacturer::find($id->getValue());
        if (! $model) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function existsByName(string $name, ?int $exceptId = null): bool
    {
        $query = EloquentManufacturer::where('name', $name);
        if ($exceptId) {
            $query->where('id', '<>', $exceptId);
        }

        return $query->exists();
    }

    public function existsBySlug(string $slug, ?int $exceptId = null): bool
    {
        $query = EloquentManufacturer::where('slug', $slug);
        if ($exceptId) {
            $query->where('id', '<>', $exceptId);
        }

        return $query->exists();
    }

    private function mapToDomain(EloquentManufacturer $model): DomainManufacturer
    {
        return new DomainManufacturer(
            id: new ManufacturerId($model->id),
            name: new ManufacturerName($model->name),
            slug: new ManufacturerSlug($model->slug ?? $model->name ?? 'manufacturer'),
            description: $model->description,
            image: $model->image,
            isActive: (bool) $model->is_active,
            isFeatured: (bool) $model->is_featured,
            sortOrder: (int) $model->sort_order,
            countryId: $model->country_id ? (int) $model->country_id : null,
            createdAt: $model->created_at ? \DateTimeImmutable::createFromInterface($model->created_at) : null,
            updatedAt: $model->updated_at ? \DateTimeImmutable::createFromInterface($model->updated_at) : null,
        );
    }
}
