# Budget Planner Backend Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the tested Laravel/PostgreSQL backend for secure accounts, encrypted budget data, expenses, and live reports.

**Architecture:** Laravel 13 exposes a versioned JSON API authenticated by Sanctum sessions. Sensitive account and financial values are encrypted in Laravel with a per-user DEK wrapped by an external KEK; PostgreSQL stores ciphertext, keyed lookup tokens, opaque UUIDs, and required relationships. Reports query candidates by blind month tokens, decrypt in Laravel, and calculate with integer centavos.

**Tech Stack:** PHP 8.5, Laravel 13, Laravel Sanctum, Laravel Socialite, PostgreSQL 16+, PHPUnit, Postman CLI

**Spec:** `docs/superpowers/specs/2026-11-08-budget-planner-mvp-design.md`

## Global Constraints

- Backend first; do not scaffold React, Vite, Tailwind, or PWA code.
- Use Laravel 13.x (`^13.0`) on PHP 8.5; Laravel 13 supports PHP 8.3–8.5.
- Production database is PostgreSQL. SQLite may run fast feature tests, but PostgreSQL integration verification is mandatory before completion.
- Use Sanctum first-party cookie sessions with CSRF protection; never store browser bearer tokens.
- Use random UUIDv4 identifiers, not sequential or time-revealing identifiers.
- Encrypt all personal and financial values before SQL with per-user 32-byte DEKs and authenticated AES-256-GCM.
- Wrap DEKs with versioned KEKs held outside PostgreSQL; never commit secrets or place them in database backups.
- Hash passwords and OTPs before encrypting their hashes at rest.
- Store money as encrypted integer centavos; accept and return decimal strings with exactly two fractional digits.
- Weeks run Sunday through Saturday in `Asia/Manila`.
- Validate before encryption, validate decrypted payload schemas after decryption, and fail closed on every crypto error.
- Scope every domain query to the authenticated user before decryption; foreign resources return `404`.
- Production sessions must use a store outside the PostgreSQL administrator boundary.
- The folder is not currently a Git repository. Include the commit steps below in the plan, but do not run `git init`, stage, or commit unless the user separately authorizes Git mutations.

## Review Focus

- Malformed or oversized money input must be rejected before centavo conversion; Task 8 pins precision, notation, sign, and overflow cases.
- Tampered, copied, or wrong-user ciphertext must fail without leaking crypto detail; Task 2 pins authentication and context binding.
- Foreign UUIDs in nested relationships must return `404` and never trigger another user's key unwrap; Tasks 7–9 pin ownership.
- Leap months and Sunday/Saturday boundaries must produce exact meal and weekly totals; Tasks 8 and 10 pin calendar behavior.
- Reset OTPs and reset grants must resist replay, direct endpoint access, session switching, and stale `auth_version`; Task 6 pins the full state machine.

---

### Task 1: Laravel API Foundation

**Files:**
- Create: Laravel 13 application scaffold at repository root while preserving `docs/`
- Modify: `composer.json`
- Modify: `.env.example`
- Modify: `bootstrap/app.php`
- Modify: `config/session.php`
- Create: `routes/api.php`
- Create: `tests/Feature/HealthTest.php`

**Interfaces:**
- Consumes: approved design document only
- Produces: Laravel application, `/api/v1/health`, Sanctum middleware pipeline, PHPUnit baseline

- [ ] **Step 1: Scaffold Laravel without overwriting the design files**

Run `composer create-project laravel/laravel:^13.0` in a temporary child directory, verify its resolved path is inside the workspace, then move scaffold contents into the root while preserving `docs/`. Run `php artisan install:api` and `composer require laravel/socialite`.

- [ ] **Step 2: Write the failing health test**

```php
public function test_health_endpoint_returns_versioned_json(): void
{
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
}
```

- [ ] **Step 3: Run the focused test and verify failure**

Run: `php artisan test --filter=HealthTest`

Expected: FAIL because `/api/v1/health` does not exist.

- [ ] **Step 4: Configure the API baseline**

Register stateful Sanctum API middleware in `bootstrap/app.php`, add the health route, set `.env.example` to PostgreSQL and non-database sessions, and set PHPUnit to SQLite plus fixed test-only encryption keys.

- [ ] **Step 5: Verify the baseline**

Run: `php artisan test --filter=HealthTest`

Expected: PASS, one test.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add composer.json composer.lock .env.example bootstrap config routes tests
git commit -m 'chore: scaffold Laravel API'
```

### Task 2: Encryption Foundation and Security Schema

**Files:**
- Create: `config/data-security.php`
- Create: `app/Security/EncryptionKeyring.php`
- Create: `app/Security/BlindIndex.php`
- Create: `app/Security/PayloadCipher.php`
- Create: `app/Security/UserKeyService.php`
- Create: `app/Models/Concerns/HasOpaqueUuid.php`
- Modify: `app/Models/User.php`
- Create: `app/Models/UserDataKey.php`
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php`
- Create: `database/migrations/2026_11_08_000100_create_user_data_keys_table.php`
- Create: `database/migrations/2026_11_08_000200_create_otp_tables.php`
- Create: `tests/Unit/Security/PayloadCipherTest.php`
- Create: `tests/Feature/Security/SecuritySchemaTest.php`

**Interfaces:**
- Consumes: Laravel configuration and Eloquent
- Produces: `EncryptionKeyring::currentVersion(): string`, `EncryptionKeyring::kek(string $version): string`, `EncryptionKeyring::identityIndexKey(): string`, `BlindIndex::identity(string $scope, string $value): string`, `BlindIndex::forUser(string $dek, string $scope, string $value): string`, `PayloadCipher::encrypt(string $dek, string $type, string $recordId, string $userId, array $fields, int $version = 1): string`, `PayloadCipher::decrypt(string $dek, string $type, string $recordId, string $userId, string $ciphertext, int $version): array`, `UserKeyService::create(User $user): string`, `UserKeyService::unwrap(User $user): string`, `UserKeyService::rewrap(User $user, string $targetVersion): void`

- [ ] **Step 1: Write failing crypto and schema tests**

```php
public function test_payload_round_trips_and_binds_record_context(): void;
public function test_tampered_ciphertext_throws_without_plaintext(): void;
public function test_ciphertext_copied_to_another_record_is_rejected(): void;
public function test_security_tables_contain_no_plain_email_password_or_otp_columns(): void;
```

Assert decrypted fields match exactly, tampering throws `DecryptException`, wrong record or user context throws `UnexpectedValueException`, and schema columns are limited to ciphertext, lookup, version, and relationship metadata.

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Unit/Security/PayloadCipherTest.php tests/Feature/Security/SecuritySchemaTest.php`

Expected: FAIL because security services and schema do not exist.

- [ ] **Step 3: Implement minimal key and payload services**

Use Laravel `Encrypter` with `aes-256-gcm`. Decode base64 keys strictly, require 32 bytes, derive per-user lookup keys with HKDF-SHA-256, produce HMAC-SHA-256 blind tokens, include `record_id`, `user_id`, `record_type`, and `schema_version` inside each encrypted JSON payload, and compare them after decrypting.

- [ ] **Step 4: Implement UUID and security models/migrations**

`HasOpaqueUuid::newUniqueId()` returns `Str::uuid()->toString()`. Disable plaintext timestamps on `User`; create `users`, `user_data_keys`, `email_verification_otps`, and `password_reset_otps` exactly as specified.

- [ ] **Step 5: Verify security foundation**

Run: `php artisan test tests/Unit/Security/PayloadCipherTest.php tests/Feature/Security/SecuritySchemaTest.php`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add config/data-security.php app/Security app/Models database/migrations tests/Unit/Security tests/Feature/Security
git commit -m 'feat: add encrypted data foundation'
```

### Task 3: Manual Registration and Email Verification

**Files:**
- Create: `app/Models/EmailVerificationOtp.php`
- Create: `app/Models/Category.php`
- Create: `database/migrations/2026_11_08_000300_create_categories_table.php`
- Create: `app/Security/UserIdentityService.php`
- Create: `app/Services/Auth/RegistrationService.php`
- Create: `app/Services/Auth/EmailVerificationService.php`
- Create: `app/Services/Categories/DefaultCategoryService.php`
- Create: `app/Http/Requests/Auth/RegisterRequest.php`
- Create: `app/Http/Requests/Auth/VerifyEmailOtpRequest.php`
- Create: `app/Http/Controllers/Api/V1/Auth/RegistrationController.php`
- Create: `app/Http/Controllers/Api/V1/Auth/EmailVerificationController.php`
- Create: `app/Mail/EmailVerificationOtpMail.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Auth/RegistrationTest.php`
- Create: `tests/Feature/Auth/EmailVerificationTest.php`

**Interfaces:**
- Consumes: Task 2 key, blind-index, and payload services
- Produces: `UserIdentityService::decrypt(User $user): array`, `UserIdentityService::replace(User $user, array $identity): void`, `RegistrationService::register(array $validated): User`, `EmailVerificationService::issue(User $user): void`, `EmailVerificationService::verify(User $user, string $otp): void`, `EmailVerificationService::resend(User $user): void`, `DefaultCategoryService::seed(User $user): void`

- [ ] **Step 1: Write failing registration and verification tests**

```php
public function test_registration_stores_no_plain_identity_or_otp_and_returns_verification_required(): void;
public function test_verification_rejects_expired_and_sixth_failed_attempt(): void;
public function test_successful_verification_seeds_sunday_ready_default_categories_once(): void;
public function test_unverified_user_cannot_create_financial_records(): void;
```

Assert `201`, `verification_required`, encrypted raw rows do not contain submitted name/email/OTP, expiry is ten minutes, resend cooldown is sixty seconds, five failures exhaust the code, and verification creates six default categories once.

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Auth/RegistrationTest.php tests/Feature/Auth/EmailVerificationTest.php`

Expected: FAIL because endpoints do not exist.

- [ ] **Step 3: Implement registration and identity persistence**

Normalize email, compute `email_lookup`, reject duplicates generically, create `User` plus DEK plus encrypted identity in one transaction, hash password with Laravel `Hash`, create a restricted session, and issue the mail OTP. Do not seed categories yet.

- [ ] **Step 4: Implement OTP issue, resend, and verification**

Hash the six-digit code before placing it in the encrypted OTP payload. On verification, update encrypted verification state, remove the OTP row, seed categories, and regenerate the session identifier in one transaction.

- [ ] **Step 5: Verify registration flow**

Run: `php artisan test tests/Feature/Auth/RegistrationTest.php tests/Feature/Auth/EmailVerificationTest.php`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add app database/migrations routes tests/Feature/Auth
git commit -m 'feat: add encrypted registration verification'
```

### Task 4: Session Authentication and Owner Authorization

**Files:**
- Create: `app/Services/Auth/SessionAuthenticationService.php`
- Create: `app/Http/Requests/Auth/LoginRequest.php`
- Create: `app/Http/Controllers/Api/V1/Auth/SessionController.php`
- Create: `app/Http/Middleware/EnsureVerifiedIdentity.php`
- Create: `app/Http/Middleware/EnsureAuthVersion.php`
- Create: `app/Http/Resources/UserResource.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Auth/SessionAuthenticationTest.php`
- Create: `tests/Feature/Auth/AuthorizationBoundaryTest.php`

**Interfaces:**
- Consumes: `UserIdentityService`, global email blind index, Sanctum session guard
- Produces: `SessionAuthenticationService::attempt(string $email, string $password, Request $request): User`, verified/auth-version middleware aliases, `/login`, `/logout`, `/me`

- [ ] **Step 1: Write failing session and authorization tests**

```php
public function test_verified_login_regenerates_session_and_sets_auth_version(): void;
public function test_correct_unverified_credentials_restore_restricted_verification_session(): void;
public function test_wrong_credentials_return_one_generic_failure(): void;
public function test_stale_auth_version_and_foreign_user_id_are_rejected(): void;
public function test_logout_invalidates_session_and_regenerates_csrf_token(): void;
```

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Auth/SessionAuthenticationTest.php tests/Feature/Auth/AuthorizationBoundaryTest.php`

Expected: FAIL because session endpoints and middleware do not exist.

- [ ] **Step 3: Implement login, verification resume, and middleware**

Look up by email HMAC, unwrap the DEK, decrypt identity, verify the encrypted password hash, regenerate the session, and store `auth_version`. Return `verification_required` only after correct credentials for an unverified account. Middleware decrypts identity and compares version before protected handlers run.

- [ ] **Step 4: Implement logout and safe user serialization**

Logout through Laravel Auth, invalidate the session, regenerate the CSRF token, and return only explicit `UserResource` fields.

- [ ] **Step 5: Verify authentication boundaries**

Run: `php artisan test tests/Feature/Auth/SessionAuthenticationTest.php tests/Feature/Auth/AuthorizationBoundaryTest.php`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add app/Services/Auth app/Http bootstrap/app.php routes/api.php tests/Feature/Auth
git commit -m 'feat: secure session authentication'
```

### Task 5: Google Signup, Login, and Safe Linking

**Files:**
- Modify: `config/services.php`
- Create: `app/Services/Auth/GoogleAuthenticationService.php`
- Create: `app/Http/Controllers/Auth/GoogleAuthenticationController.php`
- Modify: `routes/web.php`
- Create: `tests/Feature/Auth/GoogleAuthenticationTest.php`

**Interfaces:**
- Consumes: Socialite Google user, `UserIdentityService`, `UserKeyService`, `DefaultCategoryService`
- Produces: `GoogleAuthenticationService::authenticate(\Laravel\Socialite\Two\User $googleUser): User`, `/auth/google/redirect`, `/auth/google/callback`

- [ ] **Step 1: Write failing Google authentication tests**

```php
public function test_new_verified_google_identity_creates_google_only_user(): void;
public function test_verified_email_links_to_verified_manual_account(): void;
public function test_matching_unverified_manual_registration_is_deleted_and_recreated_google_only(): void;
public function test_google_callback_rejects_unverified_provider_email_and_invalid_state(): void;
```

Assert the collision removes the pending password hash, OTP, and old DEK; creates a new UUID and DEK; and seeds categories only on the verified Google account.

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Auth/GoogleAuthenticationTest.php`

Expected: FAIL because Google routes and service do not exist.

- [ ] **Step 3: Implement Socialite redirect and callback**

Use stateful Socialite flow, require provider-verified email, store only HMAC lookup tokens, never persist provider access/refresh tokens, and regenerate the session after authentication.

- [ ] **Step 4: Implement verified linking and pending-account replacement**

Perform link or replacement in a transaction. Pending replacement must cascade old OTP/key state before creating the new verified Google-only account.

- [ ] **Step 5: Verify Google authentication**

Run: `php artisan test tests/Feature/Auth/GoogleAuthenticationTest.php`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add config/services.php app/Services/Auth app/Http/Controllers/Auth routes/web.php tests/Feature/Auth/GoogleAuthenticationTest.php
git commit -m 'feat: add secure Google authentication'
```

### Task 6: OTP-Gated Password Reset

**Files:**
- Create: `app/Models/PasswordResetOtp.php`
- Create: `app/Services/Auth/PasswordResetService.php`
- Create: `app/Http/Requests/Auth/ForgotPasswordRequest.php`
- Create: `app/Http/Requests/Auth/VerifyPasswordResetOtpRequest.php`
- Create: `app/Http/Requests/Auth/ResetPasswordRequest.php`
- Create: `app/Http/Controllers/Api/V1/Auth/PasswordResetController.php`
- Create: `app/Mail/PasswordResetOtpMail.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Auth/PasswordResetTest.php`

**Interfaces:**
- Consumes: encrypted identity/OTP services, non-PostgreSQL session, Laravel mailer
- Produces: `PasswordResetService::request(string $email): void`, `PasswordResetService::verify(string $email, string $otp, Request $request): void`, `PasswordResetService::reset(string $password, Request $request): void`, `/password/forgot`, `/password/verify-otp`, `/password/reset`

- [ ] **Step 1: Write failing reset-state tests**

```php
public function test_forgot_response_is_identical_for_unknown_google_only_throttled_and_manual_accounts(): void;
public function test_valid_otp_is_required_before_reset_grant_and_form(): void;
public function test_grant_is_bound_to_session_user_purpose_expiry_and_auth_version(): void;
public function test_replayed_otp_grant_and_direct_reset_are_rejected(): void;
public function test_reset_replaces_password_increments_auth_version_and_invalidates_sessions(): void;
public function test_manual_account_linked_to_google_can_reset_but_google_only_account_cannot(): void;
```

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Auth/PasswordResetTest.php`

Expected: FAIL because reset endpoints do not exist.

- [ ] **Step 3: Implement generic reset request and encrypted OTP**

For any email domain, return the same `202` body. Issue mail only when decrypted identity contains a manual password hash. Apply ten-minute expiry, five attempts, sixty-second resend cooldown, and single-use deletion.

- [ ] **Step 4: Implement verification grant and final reset**

After valid OTP, delete the OTP row, regenerate the anonymous session, and store a ten-minute one-use grant bound to user UUID, session, purpose, and current `auth_version`. The reset endpoint accepts only new password plus confirmation, increments encrypted `auth_version`, consumes the grant, invalidates the reset session, and does not log the user in.

- [ ] **Step 5: Verify reset state machine**

Run: `php artisan test tests/Feature/Auth/PasswordResetTest.php`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add app/Models/PasswordResetOtp.php app/Services/Auth/PasswordResetService.php app/Http/Requests/Auth app/Http/Controllers/Api/V1/Auth app/Mail routes/api.php tests/Feature/Auth/PasswordResetTest.php
git commit -m 'feat: add OTP-gated password reset'
```

### Task 7: Encrypted Category Management

**Files:**
- Create: `app/Services/Categories/CategoryService.php`
- Create: `app/Policies/CategoryPolicy.php`
- Create: `app/Http/Requests/Categories/StoreCategoryRequest.php`
- Create: `app/Http/Requests/Categories/UpdateCategoryRequest.php`
- Create: `app/Http/Controllers/Api/V1/CategoryController.php`
- Create: `app/Http/Resources/CategoryResource.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Categories/CategoryManagementTest.php`

**Interfaces:**
- Consumes: encrypted categories from Task 3 and verified/auth-version middleware
- Produces: `CategoryService::list(User $user): Collection`, `CategoryService::create(User $user, array $validated): Category`, `CategoryService::update(User $user, Category $category, array $validated): Category`

- [ ] **Step 1: Write failing category tests**

```php
public function test_category_name_and_type_are_ciphertext_with_blind_uniqueness(): void;
public function test_create_rejects_trimmed_empty_over_80_and_case_equivalent_names(): void;
public function test_foreign_category_returns_404_before_decryption(): void;
```

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Categories/CategoryManagementTest.php`

Expected: FAIL because category endpoints do not exist.

- [ ] **Step 3: Implement category service and policy**

Normalize names for HMAC uniqueness, encrypt name/type/timestamps, allow only `meal` and `general`, scope every lookup by `user_id`, and return explicit resources.

- [ ] **Step 4: Verify category management**

Run: `php artisan test tests/Feature/Categories/CategoryManagementTest.php`

Expected: PASS.

- [ ] **Step 5: Commit if Git is authorized**

```bash
git add app/Services/Categories app/Policies app/Http/Requests/Categories app/Http/Controllers/Api/V1/CategoryController.php app/Http/Resources/CategoryResource.php routes/api.php tests/Feature/Categories
git commit -m 'feat: add encrypted categories'
```

### Task 8: Monthly Budget and Allocation Engine

**Files:**
- Create: `app/Domain/Money.php`
- Create: `app/Domain/BudgetDayCounter.php`
- Create: `app/Models/MonthlyBudget.php`
- Create: `app/Models/BudgetAllocation.php`
- Create: `database/migrations/2026_11_08_000400_create_monthly_budgets_table.php`
- Create: `database/migrations/2026_11_08_000500_create_budget_allocations_table.php`
- Create: `app/Services/Budgets/BudgetService.php`
- Create: `app/Policies/MonthlyBudgetPolicy.php`
- Create: `app/Http/Requests/Budgets/ShowBudgetRequest.php`
- Create: `app/Http/Requests/Budgets/UpsertBudgetRequest.php`
- Create: `app/Http/Controllers/Api/V1/BudgetController.php`
- Create: `app/Http/Resources/BudgetResource.php`
- Modify: `routes/api.php`
- Create: `tests/Unit/Domain/MoneyTest.php`
- Create: `tests/Unit/Domain/BudgetDayCounterTest.php`
- Create: `tests/Feature/Budgets/BudgetManagementTest.php`

**Interfaces:**
- Consumes: per-user blind index, encrypted categories, verified session
- Produces: `Money::parse(string $decimal): int`, `Money::format(int $centavos): string`, `BudgetDayCounter::count(string $month, array $weekdays): int`, `BudgetService::find(User $user, string $month): ?MonthlyBudget`, `BudgetService::upsert(User $user, string $month, array $validated): MonthlyBudget`, `BudgetService::summary(User $user, MonthlyBudget $budget): array`

- [ ] **Step 1: Write failing money and calendar tests**

```php
public function test_money_accepts_canonical_two_decimal_strings(): void;
public function test_money_rejects_json_numbers_signs_exponents_separators_three_decimals_and_overflow(): void;
public function test_day_counter_handles_february_leap_year_and_sunday_saturday(): void;
public function test_planning_balance_does_not_change_actual_balance(): void;
public function test_foreign_or_meal_allocation_category_is_rejected(): void;
```

Assert `150.00` becomes `15000`, `0.01` becomes `1`, February 2028 counts 29 dates correctly, and weekday values must be unique integers `0..6`.

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Unit/Domain tests/Feature/Budgets/BudgetManagementTest.php`

Expected: FAIL because money, calendar, and budget code do not exist.

- [ ] **Step 3: Implement money and day-count value logic**

Parse strings manually or with validated digit operations; never cast through float. Count actual matching dates in the requested calendar month using immutable dates in `Asia/Manila`.

- [ ] **Step 4: Implement encrypted budget upsert and allocation transaction**

Use `month_lookup` HMAC for uniqueness, encrypt month/allowance/daily meal/weekdays, encrypt allocation amounts, validate same-owner general categories, and replace allocations atomically.

- [ ] **Step 5: Implement budget summary**

Decrypt only the authenticated user's budget and allocations; return planned meal total, other planned total, and planning balance as decimal strings. Actual fields remain zero until expense aggregation exists.

- [ ] **Step 6: Verify budget engine**

Run: `php artisan test tests/Unit/Domain tests/Feature/Budgets/BudgetManagementTest.php`

Expected: PASS.

- [ ] **Step 7: Commit if Git is authorized**

```bash
git add app/Domain app/Models app/Services/Budgets app/Policies app/Http/Requests/Budgets app/Http/Controllers/Api/V1/BudgetController.php app/Http/Resources/BudgetResource.php database/migrations routes/api.php tests/Unit/Domain tests/Feature/Budgets
git commit -m 'feat: add encrypted budget engine'
```

### Task 9: Encrypted Expense API and Category Merge Completion

**Files:**
- Create: `app/Models/Expense.php`
- Create: `database/migrations/2026_11_08_000600_create_expenses_table.php`
- Create: `app/Services/Expenses/ExpenseService.php`
- Create: `app/Policies/ExpensePolicy.php`
- Create: `app/Http/Requests/Expenses/ListExpensesRequest.php`
- Create: `app/Http/Requests/Expenses/StoreExpenseRequest.php`
- Create: `app/Http/Requests/Expenses/UpdateExpenseRequest.php`
- Create: `app/Http/Requests/Categories/MergeCategoryRequest.php`
- Create: `app/Http/Controllers/Api/V1/ExpenseController.php`
- Create: `app/Http/Resources/ExpenseResource.php`
- Modify: `app/Services/Categories/CategoryService.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Expenses/ExpenseManagementTest.php`
- Create: `tests/Feature/Categories/CategoryMergeTest.php`

**Interfaces:**
- Consumes: `Money`, encrypted categories, per-user month blind index
- Produces: `ExpenseService::list(User $user, array $filters): array`, `ExpenseService::create(User $user, array $validated): Expense`, `ExpenseService::update(User $user, Expense $expense, array $validated): Expense`, `ExpenseService::delete(User $user, Expense $expense): void`, `CategoryService::delete(User $user, Category $category): void`, `CategoryService::merge(User $user, Category $source, Category $target): void`

- [ ] **Step 1: Write failing expense and merge tests**

```php
public function test_expense_payload_hides_amount_date_description_and_timestamps(): void;
public function test_expense_rejects_future_invalid_money_and_foreign_category(): void;
public function test_list_filters_month_range_and_category_before_description_search(): void;
public function test_foreign_expense_returns_404_before_key_unwrap(): void;
public function test_unused_category_deletes_but_used_category_requires_merge(): void;
public function test_category_merge_reassigns_allocations_and_expenses_atomically(): void;
```

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Expenses tests/Feature/Categories/CategoryMergeTest.php`

Expected: FAIL because expense schema and endpoints do not exist.

- [ ] **Step 3: Implement expense persistence and ownership policy**

Store only UUIDs, `user_id`, `category_id`, month HMAC, ciphertext, and payload version. Validate date not later than today in `Asia/Manila`; encrypt amount centavos, date, description, and domain timestamps.

- [ ] **Step 4: Implement scoped filters and decrypted search**

Convert requested month range to month tokens, apply owner/category filters in SQL, decrypt candidate rows, apply exact date and case-insensitive description filters in Laravel, then paginate the filtered collection. Cap `per_page` at 100 and require a bounded month range no longer than 24 months.

- [ ] **Step 5: Complete category deletion and merge**

Permit direct deletion only when no allocation or expense references the category. For merge, lock source and target, verify same owner, update plaintext foreign UUIDs in allocations and expenses, and delete the source in one transaction. Decrypted payloads retain their own record IDs and owner IDs, so no re-encryption is required.

- [ ] **Step 6: Verify expenses and merge**

Run: `php artisan test tests/Feature/Expenses tests/Feature/Categories/CategoryMergeTest.php`

Expected: PASS.

- [ ] **Step 7: Commit if Git is authorized**

```bash
git add app/Models/Expense.php app/Services/Expenses app/Services/Categories/CategoryService.php app/Policies app/Http/Requests/Expenses app/Http/Controllers/Api/V1/ExpenseController.php app/Http/Resources/ExpenseResource.php database/migrations routes/api.php tests/Feature/Expenses tests/Feature/Categories/CategoryMergeTest.php
git commit -m 'feat: add encrypted expenses'
```

### Task 10: Dashboard, Weekly Summary, and Monthly Reports

**Files:**
- Create: `app/Services/Reports/ReportService.php`
- Create: `app/Http/Requests/Reports/MonthlyReportRequest.php`
- Create: `app/Http/Requests/Reports/WeeklySummaryRequest.php`
- Create: `app/Http/Controllers/Api/V1/DashboardController.php`
- Create: `app/Http/Controllers/Api/V1/ReportController.php`
- Create: `app/Http/Resources/MonthlyReportResource.php`
- Create: `app/Http/Resources/WeeklySummaryResource.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/Reports/MonthlyReportTest.php`
- Create: `tests/Feature/Reports/WeeklySummaryTest.php`
- Create: `tests/Feature/Reports/DashboardTest.php`

**Interfaces:**
- Consumes: `BudgetService`, `ExpenseService`, encrypted categories, `Money`
- Produces: `ReportService::monthly(User $user, string $month): array`, `ReportService::weekly(User $user, string $weekStart): array`, `ReportService::dashboard(User $user, string $month): array`

- [ ] **Step 1: Write failing report boundary tests**

```php
public function test_monthly_report_separates_planning_and_actual_balances(): void;
public function test_calendar_groups_decrypted_expenses_by_exact_date(): void;
public function test_category_breakdown_uses_decrypted_category_type_and_amount(): void;
public function test_week_must_start_sunday_and_excludes_adjacent_saturday_and_sunday(): void;
public function test_historical_edit_and_delete_recalculate_without_snapshot(): void;
public function test_missing_budget_returns_budget_not_configured(): void;
```

Use February 2028 and a Sunday-to-Saturday week crossing a month boundary. Assert decimal-string totals, negative overspending support, and no float drift.

- [ ] **Step 2: Run tests and verify failure**

Run: `php artisan test tests/Feature/Reports`

Expected: FAIL because report services and endpoints do not exist.

- [ ] **Step 3: Implement monthly and calendar report**

Query one user's budget and expense candidates by month HMAC, decrypt and schema-check each payload, sum integer centavos, group dates and categories in Laravel, and format once at the resource boundary.

- [ ] **Step 4: Implement weekly and dashboard summaries**

Require canonical Sunday `week_start`, compute Saturday end in `Asia/Manila`, query covered month tokens, filter exact decrypted dates, and reuse monthly calculation methods rather than duplicating formulas.

- [ ] **Step 5: Verify all reports**

Run: `php artisan test tests/Feature/Reports`

Expected: PASS.

- [ ] **Step 6: Commit if Git is authorized**

```bash
git add app/Services/Reports app/Http/Requests/Reports app/Http/Controllers/Api/V1 app/Http/Resources routes/api.php tests/Feature/Reports
git commit -m 'feat: add encrypted budget reports'
```

### Task 11: Key Operations, API Contract, Postman, and Final Security Proof

**Files:**
- Create: `app/Console/Commands/RewrapUserKeys.php`
- Create: `app/Console/Commands/RotateUserDataKey.php`
- Create: `app/Console/Commands/VerifyEncryptedStorage.php`
- Create: `tests/Feature/Security/KeyRotationTest.php`
- Create: `tests/Feature/Security/DatabaseAttackTest.php`
- Create: `tests/Feature/Security/PlaintextLeakTest.php`
- Create: `tests/Feature/Security/LoggingSafetyTest.php`
- Create: `tests/Feature/PostgreSQL/PostgreSQLCompatibilityTest.php`
- Create: `phpunit.pgsql.xml`
- Create: `docs/api/openapi.yaml`
- Create: `postman/collections/budget-planner-api.postman_collection.json`
- Create: `postman/environments/local.postman_environment.json`
- Create: `docs/security/key-recovery-runbook.md`
- Modify: `README.md`

**Interfaces:**
- Consumes: every prior API and security service
- Produces: `data:rewrap-user-keys --to=<version>`, `data:rotate-user-key <user-uuid>`, `data:verify-encrypted-storage`, OpenAPI 3.1 contract, runnable local Postman collection

- [ ] **Step 1: Write failing security-operation tests**

```php
public function test_kek_rewrap_changes_wrapper_without_changing_domain_ciphertext(): void;
public function test_user_dek_rotation_reencrypts_every_owned_payload_and_blind_index(): void;
public function test_database_writer_cannot_forge_password_verification_google_or_session_state(): void;
public function test_raw_database_and_logs_contain_none_of_the_known_plaintext_fixtures(): void;
public function test_missing_key_version_fails_closed_without_generating_replacement(): void;
```

- [ ] **Step 2: Run security tests and verify failure**

Run: `php artisan test tests/Feature/Security`

Expected: FAIL because rotation and verification commands do not exist.

- [ ] **Step 3: Implement operational commands**

Use database transactions, per-user locks, dry-run output for verification, explicit target versions, and failure summaries that never print ciphertext or decrypted data. DEK rotation must update encrypted identity, OTPs, categories, budgets, allocations, expenses, and every per-user blind index atomically.

- [ ] **Step 4: Write OpenAPI and Postman contracts**

Document every request, response, error code, cookie/CSRF step, OTP state, encrypted-storage limitation, and report field. The Postman collection runs registration, verification with a test mail hook, login, categories, budget, expense, monthly report, reset gating, logout, and negative authorization cases.

- [ ] **Step 5: Verify Laravel suite and formatting**

Run: `vendor/bin/pint --test`

Run: `php artisan test`

Expected: formatting clean and all tests PASS.

- [ ] **Step 6: Verify PostgreSQL behavior**

Start or obtain a PostgreSQL 16+ test database, configure only `phpunit.pgsql.xml`, then run `php artisan test -c phpunit.pgsql.xml --testsuite=PostgreSQL` followed by the full feature suite against PostgreSQL.

Expected: migrations apply cleanly, unique constraints and transactions behave correctly, and all PostgreSQL tests PASS. The current machine has the PHP `pdo_pgsql` extension but no detected PostgreSQL server or `psql` executable, so this step may require user-provided infrastructure.

- [ ] **Step 7: Run the local Postman collection**

Start Laravel on `http://127.0.0.1:8000`, then run:

```bash
postman collection run postman/collections/budget-planner-api.postman_collection.json --environment postman/environments/local.postman_environment.json --bail failure --report-events=false
```

Expected: all requests and test scripts PASS without uploading results. Postman CLI is declared installed by workspace instructions but is not currently discoverable on `PATH`; locate its installed executable or ask the user to repair `PATH` before this verification.

- [ ] **Step 8: Verify the recovery runbook**

Restore a retained test KEK into an isolated environment, unwrap a sample DEK, decrypt a fixture, then destroy the isolated test secrets. Document that database row deletion and full valid-snapshot rollback remain outside the MVP guarantee.

- [ ] **Step 9: Commit if Git is authorized**

```bash
git add app/Console tests/Feature/Security tests/Feature/PostgreSQL phpunit.pgsql.xml docs/api docs/security postman README.md
git commit -m 'test: prove encrypted API security'
```

## Plan Self-Review

- **Spec coverage:** Tasks cover scaffold, encryption/key lifecycle, manual and Google authentication, OTP verification, password recovery, validation, authorization, categories, budgets, expenses, reports, API documentation, Postman, PostgreSQL, and operational recovery. Frontend, PWA, deployment, recurring expenses, savings goals, and rollback-proof external auditing remain explicitly deferred.
- **Step scan:** Each task has one failing-test cycle, one minimal implementation unit, focused verification, and conditional commit. Setup is folded into the first deliverable.
- **Type consistency:** Tasks 3–11 consume the exact security signatures from Task 2; all money crosses service boundaries as integer centavos and API boundaries as decimal strings.
- **Review focus:** Tasks 2, 6, 7–10 contain direct tests for all five listed failure classes.
- **Proportion:** The plan names interfaces and proof without transcribing controller or service bodies.
