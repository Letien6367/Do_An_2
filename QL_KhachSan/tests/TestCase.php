<?php

namespace Tests;

use App\Support\TestDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        TestDatabase::assertSafe();

        return $app;
    }
}
