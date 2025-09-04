<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Domain\Products\Domain\ValueObjects\FilterType;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class FilterTypeResolverTest extends TestCase
{
    private FilterTypeResolver $resolver;
    private FilterConfigurationService|MockObject $configService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем мок конфигурационного сервиса
        $this->configService = $this->createMock(FilterConfigurationService::class);
        
        // По умолчанию настраиваем мок так, чтобы все типы были включены и не было исключений групп
        $this->configService
            ->method('isAttributeGroupExcluded')
            ->willReturn(false);
            
        $this->configService
            ->method('resolveFilterType')
            ->willReturnArgument(0); // Возвращаем оригинальный тип без изменений
            
        // По умолчанию нет специальных исключений
        $this->configService
            ->method('isSpecialException')
            ->willReturnCallback(function($attributeName, $groupName) {
                // Определяем специальные исключения для группы "Шапка"
                return $groupName === 'Шапка' && 
                       ($attributeName === 'Группа' || $attributeName === 'Производитель');
            });
            
        $this->configService
            ->method('getSpecialExceptionType')
            ->willReturnCallback(function($attributeName, $groupName) {
                if ($groupName === 'Шапка') {
                    if ($attributeName === 'Группа') return 'group';
                    if ($attributeName === 'Производитель') return 'manufacturer';
                }
                return null;
            });
            
        $this->resolver = new FilterTypeResolver($this->configService);
    }

    public function test_resolves_range_when_can_be_range()
    {
        $filterValues = [
            ['name' => '10'],
            ['name' => '20'],
            ['name' => '30'],
            ['name' => '40'],
            ['name' => '50']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Размер',
            canBeRange: true
        );

        $this->assertEquals(FilterType::RANGE, $result);
    }

    public function test_resolves_select_for_numeric_values_when_cannot_be_range()
    {
        $filterValues = [
            ['name' => '10'],
            ['name' => '20'],
            ['name' => '30']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Размер',
            canBeRange: false
        );

        $this->assertEquals(FilterType::SELECT, $result);
    }

    public function test_resolves_range_for_non_numeric_values_when_can_be_range()
    {
        $filterValues = [
            ['name' => 'Малый'],
            ['name' => 'Средний'],
            ['name' => 'Большой']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Размер',
            canBeRange: true
        );

        $this->assertEquals(FilterType::RANGE, $result);
    }

    public function test_resolves_color_type_for_color_attribute_name()
    {
        $filterValues = [
            ['name' => 'Красный'],
            ['name' => 'Синий'],
            ['name' => 'Зеленый']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Цвет корпуса',
            canBeRange: false
        );

        $this->assertEquals(FilterType::COLOR, $result);
    }

    public function test_resolves_color_type_for_color_values()
    {
        $filterValues = [
            ['name' => 'красный'],
            ['name' => 'синий'],
            ['name' => 'зеленый'],
            ['name' => 'желтый'],
            ['name' => 'черный']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Окрас',
            canBeRange: false
        );

        $this->assertEquals(FilterType::COLOR, $result);
    }



    public function test_resolves_select_for_few_values()
    {
        $filterValues = [
            ['name' => 'Да'],
            ['name' => 'Нет']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Водонепроницаемый',
            canBeRange: false
        );

        $this->assertEquals(FilterType::SELECT, $result);
    }



    public function test_handles_empty_filter_values()
    {
        $filterValues = [];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Пустой',
            canBeRange: false
        );

        $this->assertEquals(FilterType::SELECT, $result);
    }

    public function test_color_detection_by_keyword_in_attribute_name()
    {
        $colorKeywords = ['цвет', 'color', 'расцветка', 'окрас'];
        
        foreach ($colorKeywords as $keyword) {
            $result = $this->resolver->resolveFilterType(
                filterValues: [['name' => 'тест']],
                attributeName: "Тест {$keyword} тест",
                canBeRange: false
            );

            $this->assertEquals(FilterType::COLOR, $result, "Failed for keyword: {$keyword}");
        }
    }

    public function test_range_has_priority_over_color()
    {
        // Даже если атрибут цветовой, но canBeRange=true, должен быть RANGE
        $result = $this->resolver->resolveFilterType(
            filterValues: [
                ['name' => 'красный'],
                ['name' => 'синий'],
                ['name' => 'зеленый']
            ],
            attributeName: 'Цвет корпуса',
            canBeRange: true
        );

        $this->assertEquals(FilterType::RANGE, $result);
    }

    public function test_resolves_group_type_for_group_attribute_from_shapka()
    {
        $filterValues = [
            ['name' => 'Электрические'],
            ['name' => 'Гидравлические'],
            ['name' => 'Пневматические']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Группа',
            canBeRange: false,
            attributeGroupName: 'Шапка'
        );

        $this->assertEquals(FilterType::GROUP, $result);
    }

    public function test_resolves_select_for_group_variants_outside_shapka()
    {
        $filterValues = [['name' => 'Тест']];

        $groupNames = [
            'Группа',
            'группа',
            'Группа оборудования',
            'Тип группы',
            'Категория группы'
        ];

        foreach ($groupNames as $groupName) {
            $result = $this->resolver->resolveFilterType(
                filterValues: $filterValues,
                attributeName: $groupName,
                canBeRange: false,
                attributeGroupName: 'Обычная группа' // НЕ "Шапка"
            );

            // Теперь все группы кроме "Группа" из "Шапка" будут SELECT
            $this->assertEquals(FilterType::SELECT, $result, "Failed for group name: {$groupName}");
        }
    }

    public function test_group_from_shapka_has_priority_over_color()
    {
        // Атрибут "Группа" из группы "Шапка" должен быть GROUP, даже если значения цветовые
        $result = $this->resolver->resolveFilterType(
            filterValues: [
                ['name' => 'красный'],
                ['name' => 'синий'],
                ['name' => 'зеленый']
            ],
            attributeName: 'Группа',
            canBeRange: false,
            attributeGroupName: 'Шапка'
        );

        $this->assertEquals(FilterType::GROUP, $result);
    }

    public function test_color_attribute_outside_shapka_remains_color()
    {
        // Цветовой атрибут НЕ из группы "Шапка" должен быть COLOR
        $result = $this->resolver->resolveFilterType(
            filterValues: [
                ['name' => 'красный'],
                ['name' => 'синий'],
                ['name' => 'зеленый']
            ],
            attributeName: 'Группа цвета',
            canBeRange: false,
            attributeGroupName: 'Обычная группа'
        );

        $this->assertEquals(FilterType::COLOR, $result);
    }

    public function test_resolves_manufacturer_type_for_manufacturer_attribute_from_shapka()
    {
        $filterValues = [
            ['name' => 'Samsung'],
            ['name' => 'Apple'],
            ['name' => 'LG']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Производитель',
            canBeRange: false,
            attributeGroupName: 'Шапка'
        );

        $this->assertEquals(FilterType::MANUFACTURER, $result);
    }

    public function test_resolves_select_for_manufacturer_attribute_outside_shapka()
    {
        $filterValues = [
            ['name' => 'Samsung'],
            ['name' => 'Apple']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Производитель',
            canBeRange: false,
            attributeGroupName: 'Обычная группа' // НЕ "Шапка"
        );

        $this->assertEquals(FilterType::SELECT, $result);
    }

    public function test_manufacturer_from_shapka_has_priority_over_color()
    {
        // Атрибут "Производитель" из группы "Шапка" должен быть MANUFACTURER, даже если значения цветовые
        $result = $this->resolver->resolveFilterType(
            filterValues: [
                ['name' => 'красный'],
                ['name' => 'синий'],
                ['name' => 'зеленый']
            ],
            attributeName: 'Производитель',
            canBeRange: false,
            attributeGroupName: 'Шапка'
        );

        $this->assertEquals(FilterType::MANUFACTURER, $result);
    }


}
