# Budget Planner Backend

Laravel 13 JSON API for encrypted budgeting, expenses, Sunday–Saturday reports, manual/Google authentication, email verification OTP, and OTP-gated password reset.

## Local setup

1. Copy `.env.example` to `.env`.
2. Configure PostgreSQL, a non-database session/cache backend, mail, Google OAuth, and these independent 32-byte keys:

   ```powershell
   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```

   Generate separate values for `APP_KEY`, `DATA_SECURITY_KEK_V1`, and `DATA_SECURITY_IDENTITY_INDEX_KEY`. Never reuse or commit them.
3. Run `composer install`, `php artisan key:generate`, `php artisan migrate`, and `php artisan serve`.
4. The React SPA must first request `/sanctum/csrf-cookie`, preserve cookies, send the XSRF header, and use an Origin listed in `SANCTUM_STATEFUL_DOMAINS`.

For a single-node local setup without Redis, use `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync`. Database-backed cache, queues, sessions, and personal access tokens are intentionally not provisioned because this application’s database is restricted to explicitly encrypted domain data and keyed lookup metadata.

## Verification

```powershell
php artisan test
.\vendor\bin\pint --test
composer validate --strict
php artisan data:verify-encrypted-storage
```

PostgreSQL uses the database values already present in `.env`:

```powershell
php artisan test -c phpunit.pgsql.xml --testsuite=PostgreSQL
```

The Postman collection is at `postman/collections/budget-planner-api.postman_collection.json`. Set the OTP values captured from the local mail sink in `postman/environments/local.postman_environment.json`, then run it locally with result upload disabled.

## Security model

Each user has a random DEK wrapped by a versioned external KEK. AES-256-GCM ciphertext binds record ID, user ID, record type, and schema version. Email and provider lookups use a separate global HMAC key; category/month indexes use the user DEK. PostgreSQL still exposes UUID ownership relationships and keyed tokens, but not decrypted identity, money, dates, descriptions, passwords, or OTP state.

See [the key recovery runbook](docs/security/key-recovery-runbook.md) and [the OpenAPI contract](docs/api/openapi.yaml).
