<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Domain\Repositories;

use App\Domain\Manufacturers\Domain\Entities\Manufacturer;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerId;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ManufacturerRepositoryInterface
{
    public function findById(ManufacturerId $id): ?Manufacturer;

    public function findBySlug(string $slug): ?Manufacturer;

    public function getAll(
        ?bool $isActive = null,
        ?bool $isFeatured = null,
        ?int $countryId = null,
        int $page = 1,
        int $perPage = 15,
        ?string $search = null,
    ): LengthAwarePaginator;

    public function create(Manufacturer $manufacturer): Manufacturer;

    public function update(Manufacturer $manufacturer): Manufacturer;

    public function delete(ManufacturerId $id): bool;

    public function existsByName(string $name, ?int $exceptId = null): bool;

    public function existsBySlug(string $slug, ?int $exceptId = null): bool;
}



