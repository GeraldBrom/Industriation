<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\ValueObjects\FilterType;
use Illuminate\Support\Facades\Config;

class FilterConfigurationService
{
    /**
     * Проверяет, включен ли тип фильтра
     */
    public function isFilterTypeEnabled(FilterType $filterType): bool
    {
        $config = Config::get("filters.types.{$filterType->value}");
        
        return $config['enabled'] ?? false;
    }

    /**
     * Получает fallback тип для отключенного фильтра
     */
    public function getFallbackType(FilterType $filterType): FilterType
    {
        $config = Config::get("filters.types.{$filterType->value}");
        $fallbackTypeName = $config['fallback_type'] ?? Config::get('filters.global_settings.default_fallback_type', 'select');
        
        return FilterType::fromString($fallbackTypeName);
    }

    /**
     * Получает настройки для типа фильтра
     */
    public function getFilterTypeSettings(FilterType $filterType): array
    {
        $config = Config::get("filters.types.{$filterType->value}");
        
        return $config['settings'] ?? [];
    }

    /**
     * Проверяет, исключена ли группа атрибутов
     */
    public function isAttributeGroupExcluded(string $groupName, ?int $groupId = null): bool
    {
        $excludedNames = Config::get('filters.excluded_attribute_groups.names', []);
        $excludedIds = Config::get('filters.excluded_attribute_groups.ids', []);

        // Проверяем по названию
        if (in_array($groupName, $excludedNames, true)) {
            return true;
        }

        // Проверяем по ID
        if ($groupId !== null && in_array($groupId, $excludedIds, true)) {
            return true;
        }

        return false;
    }

    /**
     * Получает глобальные настройки фильтров
     */
    public function getGlobalSettings(): array
    {
        return Config::get('filters.global_settings', []);
    }

    /**
     * Получает максимальное количество значений для фильтра
     */
    public function getMaxValuesForFilter(FilterType $filterType): int
    {
        $typeSettings = $this->getFilterTypeSettings($filterType);
        $typeMaxValues = $typeSettings['max_values'] ?? null;
        
        if ($typeMaxValues !== null) {
            return (int) $typeMaxValues;
        }

        return (int) Config::get('filters.global_settings.max_values_per_filter', 200);
    }

    /**
     * Получает все доступные типы фильтров
     */
    public function getAvailableFilterTypes(): array
    {
        $types = Config::get('filters.types', []);
        $availableTypes = [];

        foreach ($types as $typeName => $config) {
            if ($config['enabled'] ?? false) {
                try {
                    $availableTypes[] = FilterType::fromString($typeName);
                } catch (\InvalidArgumentException $e) {
                    // Игнорируем неизвестные типы
                    continue;
                }
            }
        }

        return $availableTypes;
    }

    /**
     * Резолвит финальный тип фильтра с учетом включенности и fallback
     */
    public function resolveFilterType(FilterType $originalType): FilterType
    {
        // Если оригинальный тип включен, возвращаем его
        if ($this->isFilterTypeEnabled($originalType)) {
            return $originalType;
        }

        // Если отключен, получаем fallback
        $fallbackType = $this->getFallbackType($originalType);

        // Проверяем, включен ли fallback тип
        if ($this->isFilterTypeEnabled($fallbackType)) {
            return $fallbackType;
        }

        // Если и fallback отключен, возвращаем select (всегда должен быть включен)
        return FilterType::SELECT;
    }

    /**
     * Проверяет настройки производительности
     */
    public function getPerformanceSettings(): array
    {
        return Config::get('filters.performance', []);
    }

    /**
     * Получает время кеширования фильтров
     */
    public function getCacheTTL(): int
    {
        return (int) Config::get('filters.global_settings.cache_ttl', 3600);
    }

    /**
     * Проверяет, включена ли автоматическая замена на fallback
     */
    public function isAutoFallbackEnabled(): bool
    {
        return (bool) Config::get('filters.global_settings.enable_auto_fallback', true);
    }

    /**
     * Проверяет, является ли атрибут специальным исключением
     */
    public function isSpecialException(string $attributeName, ?string $groupName): bool
    {
        if ($groupName === null) {
            return false;
        }

        $exceptions = Config::get('filters.special_exceptions', []);
        
        return isset($exceptions[$groupName][$attributeName]);
    }

    /**
     * Получает тип фильтра для специального исключения
     */
    public function getSpecialExceptionType(string $attributeName, string $groupName): ?string
    {
        $exceptions = Config::get('filters.special_exceptions', []);
        
        return $exceptions[$groupName][$attributeName] ?? null;
    }

    /**
     * Получает все специальные исключения
     */
    public function getSpecialExceptions(): array
    {
        return Config::get('filters.special_exceptions', []);
    }

    /**
     * Получает список разрешенных атрибутов для группы
     */
    public function getAllowedAttributesForGroup(string $groupName): array
    {
        $exceptions = Config::get('filters.special_exceptions', []);
        
        return array_keys($exceptions[$groupName] ?? []);
    }
}