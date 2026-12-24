<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // config/cache.php falls back to the file store until the app is installed, which
        // would let rate limits leak from one test to the next.
        config(['cache.default' => 'array']);
    }
}
