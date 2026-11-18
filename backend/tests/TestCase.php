<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['db']->connection()->getDatabaseName();

        if ($app['config']['database.default'] !== 'pgsql'
            || ! preg_match('/(?:_test|_testing|_qa_[a-f0-9]+)$/', $database)) {
            throw new RuntimeException('Tests require a dedicated PostgreSQL _test database. Use frontend/tests/laravel-browser.mjs --test; never point RefreshDatabase at the application database.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost');
        $this->withCredentials();
    }
}
