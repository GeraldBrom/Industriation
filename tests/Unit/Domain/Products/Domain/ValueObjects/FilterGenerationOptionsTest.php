<?php

namespace Tests\Unit\Domain\Products\Domain\ValueObjects;

use App\Domain\Products\Domain\ValueObjects\FilterGenerationOptions;
use App\Domain\Products\Domain\ValueObjects\FilterGenerationMode;
use PHPUnit\Framework\TestCase;

class FilterGenerationOptionsTest extends TestCase
{
    public function test_can_create_with_default_values()
    {
        $options = FilterGenerationOptions::create();

        $this->assertEquals(FilterGenerationMode::HUNDRED_PERCENT, $options->getMode());
        $this->assertEquals(100.0, $options->getMinCoverage());
        $this->assertEquals(200, $options->getMaxValues());
        $this->assertEquals(10, $options->getBatchSize());
        $this->assertTrue($options->isForce());
        $this->assertFalse($options->isDryRun());
        $this->assertFalse($options->isParentOnly());
    }

    public function test_can_create_with_custom_values()
    {
        $options = FilterGenerationOptions::create(
            mode: 'smart',
            minCoverage: 50.0,
            maxValues: 100,
            batchSize: 5,
            force: false,
            isDryRun: true,
            parentOnly: true
        );

        $this->assertEquals(FilterGenerationMode::SMART, $options->getMode());
        $this->assertEquals(50.0, $options->getMinCoverage());
        $this->assertEquals(100, $options->getMaxValues());
        $this->assertEquals(5, $options->getBatchSize());
        $this->assertFalse($options->isForce());
        $this->assertTrue($options->isDryRun());
        $this->assertTrue($options->isParentOnly());
    }

    public function test_throws_exception_for_invalid_max_values()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Максимальное количество значений должно быть больше 0');

        FilterGenerationOptions::create(maxValues: 0);
    }

    public function test_throws_exception_for_invalid_batch_size()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Размер пакета должен быть больше 0');

        FilterGenerationOptions::create(batchSize: 0);
    }

    public function test_accepts_zero_min_coverage()
    {
        $options = FilterGenerationOptions::create(minCoverage: 0.0);

        $this->assertEquals(0.0, $options->getMinCoverage());
        $this->assertEquals(1, $options->getMinProductsThreshold(1000)); // min 1 даже при 0%
    }

    public function test_accepts_100_min_coverage()
    {
        $options = FilterGenerationOptions::create(minCoverage: 100.0);

        $this->assertEquals(100.0, $options->getMinCoverage());
    }

    public function test_different_modes_work()
    {
        $modes = ['smart', 'aggregated', 'direct', '100-percent'];

        foreach ($modes as $mode) {
            $options = FilterGenerationOptions::create(mode: $mode);
            $this->assertEquals($mode, $options->getMode()->toString());
        }
    }
}
