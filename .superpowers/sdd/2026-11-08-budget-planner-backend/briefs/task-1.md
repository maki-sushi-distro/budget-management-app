# Task 1 brief — Laravel API Foundation

Scaffold Laravel 13 at the repository root while preserving `docs/`. Install Sanctum API support and Laravel Socialite. Add a versioned JSON health endpoint, PostgreSQL production defaults, non-database sessions, SQLite test configuration, and fixed test-only crypto keys.

Required test:

```php
public function test_health_endpoint_returns_versioned_json(): void
{
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
}
```

Verification: `php artisan test --filter=HealthTest` must fail before route implementation and pass afterward.
