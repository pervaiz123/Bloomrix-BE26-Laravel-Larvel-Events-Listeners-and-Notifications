<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\URL;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The app's .env.example uses an Apache subdirectory URL. Feature tests
        // must target Laravel's root routes instead of that browser deployment path.
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }
}
