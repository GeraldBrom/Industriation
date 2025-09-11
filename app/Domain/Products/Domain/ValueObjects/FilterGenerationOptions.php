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
        private readonly bool $parentOnly,
        private readonly FilterValueSortOrder $sortOrder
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
        bool $parentOnly = false,
        string $sortOrder = 'smart-alpha-numeric'
    ): self {
        return new self(
            FilterGenerationMode::fromString($mode),
            $minCoverage,
            $maxValues,
            $batchSize,
            $force,
            $isDryRun,
            $parentOnly,
            FilterValueSortOrder::fromString($sortOrder)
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

    public function getSortOrder(): FilterValueSortOrder
    {
        return $this->sortOrder;
    }

    public function getMinProductsThreshold(int $totalProducts): int
    {
        // Для режима 100-percent создаем фильтры для всех атрибутов, 
        // даже если они встречаются только в одном товаре
        if ($this->mode === FilterGenerationMode::HUNDRED_PERCENT) {
            return 1; // Минимальный порог - хотя бы один товар
        }
        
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

enum FilterValueSortOrder: string
{
    case SMART_ALPHA_NUMERIC = 'smart-alpha-numeric';  // Умная алфавитно-числовая сортировка (по умолчанию)
    case COUNT_DESC = 'count-desc';           // По убыванию количества товаров
    case COUNT_ASC = 'count-asc';             // По возрастанию количества товаров
    case ALPHABETICAL_ASC = 'alpha-asc';     // По алфавиту А-Я
    case ALPHABETICAL_DESC = 'alpha-desc';   // По алфавиту Я-А
    case VALUE_ASC = 'value-asc';            // По значению (числовая сортировка для чисел)
    case VALUE_DESC = 'value-desc';          // По значению (числовая сортировка для чисел) по убыванию

    public static function fromString(string $order): self
    {
        return match($order) {
            'smart-alpha-numeric' => self::SMART_ALPHA_NUMERIC,
            'count-desc' => self::COUNT_DESC,
            'count-asc' => self::COUNT_ASC,
            'alpha-asc' => self::ALPHABETICAL_ASC,
            'alpha-desc' => self::ALPHABETICAL_DESC,
            'value-asc' => self::VALUE_ASC,
            'value-desc' => self::VALUE_DESC,
            default => throw new \InvalidArgumentException("Неизвестный тип сортировки: {$order}")
        };
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function getDescription(): string
    {
        return match($this) {
            self::SMART_ALPHA_NUMERIC => 'Умная алфавитно-числовая (30 перед 200)',
            self::COUNT_DESC => 'По убыванию количества товаров',
            self::COUNT_ASC => 'По возрастанию количества товаров', 
            self::ALPHABETICAL_ASC => 'По алфавиту (А-Я)',
            self::ALPHABETICAL_DESC => 'По алфавиту (Я-А)',
            self::VALUE_ASC => 'По значению (по возрастанию)',
            self::VALUE_DESC => 'По значению (по убыванию)'
        };
    }

    public function getSqlOrderClause(string $dbDriver = 'mysql'): string
    {
        return match($this) {
            self::SMART_ALPHA_NUMERIC => $this->getSmartAlphaNumericOrder($dbDriver),
            self::COUNT_DESC => 'count DESC, value_name ASC',
            self::COUNT_ASC => 'count ASC, value_name ASC',
            self::ALPHABETICAL_ASC => 'value_name ASC',
            self::ALPHABETICAL_DESC => 'value_name DESC',
            self::VALUE_ASC => 'CAST(value_name AS DECIMAL(20,2)) ASC, value_name ASC',
            self::VALUE_DESC => 'CAST(value_name AS DECIMAL(20,2)) DESC, value_name DESC'
        };
    }

    private function getSmartAlphaNumericOrder(string $dbDriver): string
    {
        return match($dbDriver) {
            'mysql' => '
                CASE 
                    WHEN value_name REGEXP \'^[0-9]+(\\.[0-9]+)?$\' THEN 0 
                    ELSE 1 
                END ASC,
                CASE 
                    WHEN value_name REGEXP \'^[0-9]+(\\.[0-9]+)?$\' THEN CAST(value_name AS DECIMAL(20,2)) 
                    ELSE NULL 
                END ASC,
                value_name ASC',
            'sqlite' => '
                CASE 
                    WHEN CAST(value_name AS REAL) = 0 AND value_name != \'0\' AND value_name != \'0.0\' THEN 1
                    ELSE 0 
                END ASC,
                CASE 
                    WHEN CAST(value_name AS REAL) = 0 AND value_name != \'0\' AND value_name != \'0.0\' THEN NULL
                    ELSE CAST(value_name AS REAL) 
                END ASC,
                value_name ASC',
            default => 'value_name ASC'
        };
    }
}
