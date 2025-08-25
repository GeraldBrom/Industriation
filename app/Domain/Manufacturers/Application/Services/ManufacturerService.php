<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Application\Services;

use App\Domain\Manufacturers\Domain\Entities\Manufacturer;
use App\Domain\Manufacturers\Domain\Repositories\ManufacturerRepositoryInterface;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerId;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerName;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerSlug;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ManufacturerService
{
    public function __construct(private ManufacturerRepositoryInterface $repository)
    {
    }

    public function list(
        ?bool $isActive = null,
        ?bool $isFeatured = null,
        ?int $countryId = null,
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
    ): LengthAwarePaginator {
        return $this->repository->getAll($isActive, $isFeatured, $countryId, $page, $perPage, $search);
    }

    public function getById(int $id): ?Manufacturer
    {
        return $this->repository->findById(new ManufacturerId($id));
    }

    public function getBySlug(string $slug): ?Manufacturer
    {
        return $this->repository->findBySlug($slug);
    }

    public function create(array $data): Manufacturer
    {
        if ($this->repository->existsByName($data['name'])) {
            throw new \InvalidArgumentException('Производитель с таким названием уже существует');
        }

        $manufacturer = new Manufacturer(
            id: new ManufacturerId(0),
            name: new ManufacturerName($data['name']),
            slug: new ManufacturerSlug($data['slug']),
            description: $data['description'] ?? null,
            image: $data['image'] ?? null,
            isActive: (bool) ($data['is_active'] ?? true),
            isFeatured: (bool) ($data['is_featured'] ?? false),
            sortOrder: (int) ($data['sort_order'] ?? 0),
            countryId: $data['country_id'] ?? null,
        );

        return $this->repository->create($manufacturer);
    }

    public function update(int $id, array $data): Manufacturer
    {
        $existing = $this->getById($id);
        if (!$existing) {
            throw new \InvalidArgumentException('Производитель не найден');
        }

        if (isset($data['name'])) {
            if ($this->repository->existsByName($data['name'], $id)) {
                throw new \InvalidArgumentException('Производитель с таким названием уже существует');
            }
            $existing->changeName(new ManufacturerName($data['name']));
        }
        if (isset($data['slug'])) {
            if ($this->repository->existsBySlug($data['slug'], $id)) {
                throw new \InvalidArgumentException('Производитель с таким slug уже существует');
            }
            $existing->changeSlug(new ManufacturerSlug($data['slug']));
        }
        if (array_key_exists('description', $data)) {
            $existing->changeDescription($data['description']);
        }
        if (array_key_exists('image', $data)) {
            $existing->changeImage($data['image']);
        }
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $existing->changeSortOrder((int) $data['sort_order']);
        }
        if (array_key_exists('is_active', $data) && $data['is_active'] !== null) {
            $data['is_active'] ? $existing->activate() : $existing->deactivate();
        }
        if (array_key_exists('is_featured', $data) && $data['is_featured'] !== null) {
            $data['is_featured'] ? $existing->feature() : $existing->unfeature();
        }
        if (array_key_exists('country_id', $data)) {
            $existing->setCountryId($data['country_id']);
        }

        return $this->repository->update($existing);
    }

    public function delete(int $id): bool
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return false;
        }
        return $this->repository->delete(new ManufacturerId($id));
    }
}



