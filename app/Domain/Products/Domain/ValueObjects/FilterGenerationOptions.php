<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

final class FilterGenerationOptions
{
    public function __construct(
        private readonly FilterGenerationMode $mode,
        private readonly float $minCoverage,
        private readonly int $maxValues,
        private readonly int $batchSize,
        private readonly bool $force,
        private readonly bool $isDryRun,
        private readonly bool $parentOnly
    ) {
        if ($minCoverage < 0 || $minCoverage > 100) {
            throw new \InvalidArgumentException('Минимальное покрытие должно быть от 0 до 100%');
        }

        if ($maxValues < 1) {
            throw new \InvalidArgumentException('Максимальное количество значений должно быть больше 0');
        }

        if ($batchSize < 1) {
            throw new \InvalidArgumentException('Размер пакета должен быть больше 0');
        }
    }

    public static function create(
        string $mode = '100-percent',
        float $minCoverage = 100.0,
        int $maxValues = 200,
        int $batchSize = 10,
        bool $force = true,
        bool $isDryRun = false,
        bool $parentOnly = false
    ): self {
        return new self(
            FilterGenerationMode::fromString($mode),
            $minCoverage,
            $maxValues,
            $batchSize,
            $force,
            $isDryRun,
            $parentOnly
        );
    }

    public function getMode(): FilterGenerationMode
    {
        return $this->mode;
    }

    public function getMinCoverage(): float
    {
        return $this->minCoverage;
    }

    public function getMaxValues(): int
    {
        return $this->maxValues;
    }

    public function getBatchSize(): int
    {
        return $this->batchSize;
    }

    public function isForce(): bool
    {
        return $this->force;
    }

    public function isDryRun(): bool
    {
        return $this->isDryRun;
    }

    public function isParentOnly(): bool
    {
        return $this->parentOnly;
    }

    public function getMinProductsThreshold(int $totalProducts): int
    {
        return max(1, (int) ($totalProducts * $this->minCoverage / 100));
    }
}

enum FilterGenerationMode: string
{
    case SMART = 'smart';
    case AGGREGATED = 'aggregated';
    case DIRECT = 'direct';
    case HUNDRED_PERCENT = '100-percent';

    public static function fromString(string $mode): self
    {
        return match($mode) {
            'smart' => self::SMART,
            'aggregated' => self::AGGREGATED,
            'direct' => self::DIRECT,
            '100-percent' => self::HUNDRED_PERCENT,
            default => throw new \InvalidArgumentException("Неизвестный режим генерации: {$mode}")
        };
    }

    public function toString(): string
    {
        return $this->value;
    }
}
