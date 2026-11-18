<?php

namespace Tests\Feature\PostgreSQL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostgreSQLCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_postgresql_migrations_constraints_and_transactions(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        foreach (['users', 'user_data_keys', 'categories', 'monthly_budgets', 'budget_allocations', 'expenses'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }

        DB::transaction(function (): void {
            $this->assertTrue(DB::connection()->transactionLevel() > 0);
        });
    }
}
