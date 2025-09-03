<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\ValueObjects\FilterType;
use PHPUnit\Framework\TestCase;

class FilterTypeResolverTest extends TestCase
{
    private FilterTypeResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new FilterTypeResolver();
    }

    public function test_resolves_range_for_numeric_values_when_can_be_range()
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

    public function test_resolves_select_for_non_numeric_values_even_when_can_be_range()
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

        $this->assertEquals(FilterType::SELECT, $result);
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

    public function test_resolves_checkbox_for_many_values()
    {
        $filterValues = [];
        for ($i = 1; $i <= 15; $i++) {
            $filterValues[] = ['name' => "Значение {$i}"];
        }

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Характеристики',
            canBeRange: false
        );

        $this->assertEquals(FilterType::CHECKBOX, $result);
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

    public function test_handles_mixed_numeric_and_text_values()
    {
        $filterValues = [
            ['name' => '10'],
            ['name' => '20'],
            ['name' => 'Не указано'],
            ['name' => '30'],
            ['name' => 'Другое']
        ];

        // Менее 80% числовых значений (3 из 5), не должен быть range
        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Размер',
            canBeRange: true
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

    public function test_numeric_threshold_for_range()
    {
        // Ровно 8 числовых из 10 значений = 80%, должно быть range
        $filterValues = [
            ['name' => '1'], ['name' => '2'], ['name' => '3'], ['name' => '4'],
            ['name' => '5'], ['name' => '6'], ['name' => '7'], ['name' => '8'],
            ['name' => 'текст1'], ['name' => 'текст2']
        ];

        $result = $this->resolver->resolveFilterType(
            filterValues: $filterValues,
            attributeName: 'Размер',
            canBeRange: true
        );

        $this->assertEquals(FilterType::RANGE, $result);
    }
}
