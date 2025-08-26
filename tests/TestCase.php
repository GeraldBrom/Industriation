<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Макрос для совместимости assertUnprocessableEntity -> assertUnprocessable
        if (! method_exists(TestResponse::class, 'assertUnprocessableEntity')) {
            TestResponse::macro('assertUnprocessableEntity', function () {
                /** @var TestResponse $this */
                return $this->assertUnprocessable();
            });
        }
    }
}
