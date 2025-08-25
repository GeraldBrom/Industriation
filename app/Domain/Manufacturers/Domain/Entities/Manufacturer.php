<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Domain\Entities;

use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerId;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerName;
use App\Domain\Manufacturers\Domain\ValueObjects\ManufacturerSlug;

class Manufacturer
{
    public function __construct(
        private ManufacturerId $id,
        private ManufacturerName $name,
        private ManufacturerSlug $slug,
        private ?string $description = null,
        private ?string $image = null,
        private bool $isActive = true,
        private bool $isFeatured = false,
        private int $sortOrder = 0,
        private ?int $countryId = null,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null,
    ) {}

    public function getId(): ManufacturerId
    {
        return $this->id;
    }

    public function getName(): ManufacturerName
    {
        return $this->name;
    }

    public function getSlug(): ManufacturerSlug
    {
        return $this->slug;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getCountryId(): ?int
    {
        return $this->countryId;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function changeName(ManufacturerName $name): void
    {
        $this->name = $name;
    }

    public function changeSlug(ManufacturerSlug $slug): void
    {
        $this->slug = $slug;
    }

    public function changeDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function changeImage(?string $image): void
    {
        $this->image = $image;
    }

    public function changeSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    public function feature(): void
    {
        $this->isFeatured = true;
    }

    public function unfeature(): void
    {
        $this->isFeatured = false;
    }

    public function setCountryId(?int $countryId): void
    {
        $this->countryId = $countryId;
    }
}



