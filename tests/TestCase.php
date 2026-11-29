<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests use RefreshDatabase, which wipes the database it runs on.
        // Never let them touch the real MySQL database.
        $connection = config('database.default');
        $database   = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail("Refusing to run tests on [{$connection}:{$database}]. Tests must use in-memory SQLite (see phpunit.xml).");
        }

        // Front-end assets are not built in the test environment
        $this->withoutVite();
    }
}
