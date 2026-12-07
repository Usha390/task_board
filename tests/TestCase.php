<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Suraksha: test kokhono asol (MySQL) database e chalbe na.
        // RefreshDatabase database muche dey, tai age-i check kori.
        $connection = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION');

        if ($connection !== 'sqlite') {
            throw new RuntimeException(
                'Tests must run on the SQLite in-memory database. Check the DB_CONNECTION line in phpunit.xml.'
            );
        }

        parent::setUp();

        // Test e Vite build lage na
        $this->withoutVite();
    }
}