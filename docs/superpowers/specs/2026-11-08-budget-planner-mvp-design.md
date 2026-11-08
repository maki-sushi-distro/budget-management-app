# Budget Planner MVP Design

**Date:** 2026-11-08  
**Status:** Awaiting approval

## Intent

Build a responsive personal budget planner for students and other allowance-based users. The product must answer three questions quickly:

1. How much can I still spend?
2. How much did I spend this week and month?
3. How much remains after planned meals, other allocations, and recorded expenses?

The first release is a thin, complete full-stack product. It uses the planned React, Laravel, and PostgreSQL architecture without building later features prematurely.

## Goals

- Support manual signup, email OTP verification, password login, Google signup/login, and logout.
- Support password reset through the email used for manual registration, regardless of email domain.
- Link Google login to an existing verified manual account when the verified email matches.
- Keep every user's budgets, categories, allocations, and expenses private.
- Maintain one independent budget for each calendar month.
- Let users set a monthly allowance, daily meal amount, and applicable weekdays ordered Sunday through Saturday.
- Keep planned money separate from money actually spent.
- Let users create, edit, delete, search, and filter expenses.
- Supply editable default expense categories for each new account.
- Show live weekly and monthly summaries.
- Show a monthly expense report with a calendar; selecting a date reveals that day's expenses.
- Preserve past months as historical reports while allowing corrections that immediately recalculate totals.
- Work well on desktop and mobile screens.
- Encrypt personal and financial values inside Laravel before they reach PostgreSQL.
- Keep each user's data under a separate data-encryption key so a database administrator or database-only attacker cannot read stored values.

## Non-goals

- PWA installation, offline entry, and synchronization
- Recurring expenses
- Savings goals
- Admin roles or shared budgets
- Social providers other than Google
- Email marketing, notifications, or reminders
- Advanced charting and Recharts in the MVP
- Deployment automation
- Multiple currencies or user-selectable time zones
- Permanently closing or locking a completed month

## Anti-goals

- Do not reduce the allowance when a user creates a plan. Only recorded expenses affect the actual balance.
- Do not calculate money with binary floating-point arithmetic.
- Do not expose another user's records through IDs, filters, reports, or category reassignment.
- Do not automatically link Google to an unverified manual email.
- Do not scaffold abstractions, services, queues, or infrastructure for deferred features.
- Do not store financial amounts, dates, descriptions, category details, budget settings, names, emails, Google subjects, or domain timestamps as plaintext.
- Do not store encryption master keys or unwrapped user keys in PostgreSQL, source control, logs, caches shared with database administrators, or database backups.
- Do not claim protection from an attacker who controls the running Laravel process, production session store, or secret store; that attacker can invoke application decryption.
- Do not claim prevention of database-row deletion or replay of an older valid database snapshot. The MVP detects forged or misplaced ciphertext but defers external rollback-proof auditing.

## Constraints and defaults

- Frontend: React with Vite, TypeScript, Tailwind CSS, and selected shadcn/ui components.
- Backend: Laravel REST API with Sanctum cookie sessions.
- Database: PostgreSQL.
- Google OAuth: Laravel's supported Google OAuth provider integration.
- Currency: Philippine peso (`PHP`, displayed as `₱`) for the MVP.
- Product time zone: `Asia/Manila` for month and week boundaries.
- Weeks start Sunday and end Saturday.
- API money values are decimal strings with two fractional digits.
- Laravel converts validated money strings to integer centavos before encryption. Binary floating-point is never used.
- PostgreSQL stores sensitive domain values only as authenticated ciphertext in `TEXT` columns.
- The backend owns validation, authorization, decryption, aggregation, and balance calculations.
- The frontend formats backend results and never recomputes authoritative balances.
- Local PostgreSQL is configured through environment variables. Docker and deployment configuration are deferred.
- Current supported framework versions will be selected from official documentation during implementation.
- Production encryption master keys and blind-index keys live in an application secret manager separate from PostgreSQL. Local development uses uncommitted environment secrets.
- The database threat includes read and write access plus access to public login endpoints. Security-critical account state must therefore be encrypted or application-authenticated, not merely stored beside encrypted financial rows.
- Local sessions use a non-database driver. Production sessions use a dedicated store outside the PostgreSQL administrator boundary.

## Approaches considered

### Thin full-stack vertical slice — selected

Build the real React frontend, Laravel API, PostgreSQL schema, authentication, budget engine, expense workflow, and reports. Defer PWA, recurring expenses, advanced charts, and deployment. This provides useful end-to-end behavior without throwaway storage or speculative modules.

### Frontend-only prototype — rejected

Use React and browser storage first. This is faster to demonstrate but creates a temporary data layer, delays privacy and account behavior, and must later be replaced.

### Full blueprint in one release — rejected

Build authentication, all reports, PWA, recurring expenses, charts, offline support, and deployment together. This delays feedback and adds several independent risks before the core money model is proven.

### Security architecture: application encryption plus per-user envelope keys — selected

Laravel encrypts sensitive values before issuing SQL. Each user receives a random 256-bit data-encryption key (DEK). A separate application master key, also called a key-encryption key (KEK), wraps the DEK. PostgreSQL stores only the wrapped DEK. The KEK never enters PostgreSQL or its backups.

This combines simple application-layer encryption with per-user key isolation. Rotating the KEK only rewraps user DEKs; it does not decrypt every financial record. Rotating one user's DEK re-encrypts only that user's records.

PostgreSQL `pgcrypto` is not used because it executes encryption inside the database server and therefore does not protect against a database administrator. Zero-knowledge browser encryption is not used because it would prevent backend-generated reports and complicate Google login and recovery.

The database must retain minimal structural metadata so relations work: opaque UUIDs, ownership and foreign-key relationships, ciphertext/key versions, and keyed blind lookup tokens. A database administrator can infer record counts and relationships but cannot read financial or personal values.

## Delivery order

Implementation is backend-first.

The first delivery contains only the Laravel/PostgreSQL service: migrations, models, authentication, email OTP verification, Google account linking, category seeding and management, monthly budgets and allocations, expense CRUD, calculation and report endpoints, API documentation, a Postman collection, and focused automated tests.

React scaffolding and all frontend screens wait until the backend contract and calculations pass. This order makes the backend API the source of truth and avoids duplicating money rules in the client.

## Product structure

### Authentication

Manual signup collects name, email, and password. The server creates an unverified user, signs the user into a restricted session, and emails a six-digit OTP. The user cannot access financial routes until the OTP is verified.

Names, emails, password hashes, verification state, and account timestamps are encrypted inside the user's identity payload. A normalized email blind index supports unique lookup without storing the email itself. Passwords remain one-way hashes before their hash values are encrypted at rest.

OTP defaults:

- Six numeric digits
- Ten-minute expiry
- Hashed at rest
- Five failed attempts per code
- Sixty-second resend cooldown
- Old code invalidated when a new code is issued
- Rate-limited signup, verification, and resend endpoints

The OTP hash, expiry, failure count, and resend state are stored inside an encrypted OTP payload so a database writer cannot replace the hash or mark the account verified. Successful verification updates the encrypted identity state in the same transaction that removes the OTP record.

Google login redirects through the Laravel backend. On callback:

- If the Google subject blind token already exists, sign in that user.
- If the provider returns a verified email matching a verified user, attach the Google subject blind token and sign in the existing user.
- If the email is new, create an already-verified Google user and seed default categories.
- If the email matches an unverified manual registration, delete that pending account, its OTP, and its DEK, then create a fresh verified Google-only account with a new DEK and default categories. Do not preserve or link the attacker-known manual password.

Manual passwords remain valid after a Google account is linked. Google-only users have no password hash inside their encrypted identity payload.

The Google subject is stored as a keyed blind token rather than plaintext. Provider access and refresh tokens are not stored because the application only needs identity at login.

Unverified manual registrations cannot create budgets, categories, allocations, expenses, or reports. Default categories are seeded only after successful email verification. This guarantees that replacing a pending registration during Google login cannot discard financial data.

If an unverified manual user loses the restricted signup session, correct email and password credentials create a new restricted unverified session and allow OTP verification or resend. The server regenerates the session identifier before entering that flow. Incorrect credentials retain the generic login failure and reveal no verification state.

### Password reset

Any account created through manual registration may reset its password through its registered email, including accounts later linked to Google. Email domains are not restricted to Google. A Google-only account cannot use forgot-password to create its first manual password.

`POST /api/v1/password/forgot` always returns the same accepted response whether the email is unknown, belongs to a Google-only account, is rate-limited, or receives a reset OTP. This prevents account and authentication-method enumeration.

For eligible accounts, the server emails a six-digit reset OTP with these defaults:

- Ten-minute expiry
- Five failed attempts
- Sixty-second resend cooldown
- Single use
- Old code invalidated when a new code is issued
- OTP hash and state stored only inside an encrypted payload

`POST /api/v1/password/verify-otp` accepts the normalized email and OTP. A valid code proves control of the registered mailbox, deletes the OTP row, regenerates the anonymous session identifier, and creates a short-lived password-reset grant in the non-PostgreSQL session store. Only then may the frontend display the password-reset form.

The reset grant is single-use, expires after ten minutes, and is bound to the session, user UUID, current encrypted `auth_version`, and `password-reset` purpose. It is never stored in PostgreSQL or accepted through a URL query string.

`POST /api/v1/password/reset` accepts only the new password and confirmation from a session holding a valid reset grant. On success, one transaction replaces the encrypted password hash and increments the encrypted `auth_version`. The application consumes the reset grant, invalidates the reset session, and regenerates the CSRF token. All existing authenticated sessions become invalid because requests must match the session's `auth_version` to the current encrypted account value.

### Main screens

1. **Signup and login** — manual credentials, OTP verification, and Google entry.
2. **Dashboard** — current month's allowance, planned balance, actual spending, actual balance, current week total, and recent expenses.
3. **Monthly Planner** — allowance, daily meal amount, Sunday-to-Saturday weekday selector, and other planned category allocations.
4. **Expenses** — create, edit, delete, search, category filter, and date filter.
5. **Reports** — live monthly totals, month selector, spending calendar, selected-day expense details, category breakdown, and Sunday-to-Saturday weekly summaries.
6. **Categories** — add, rename, change type, delete, or merge categories.

Desktop navigation uses a small sidebar. Mobile navigation uses a compact bottom or top navigation pattern based on available width. The approved Reports layout combines the calendar and monthly report on one screen.

## Core behavior

### Monthly budget

Each user can have at most one budget for a month. The record uses the month's first date as its identity rather than separate month and year integers.

The user sets:

- Monthly allowance
- Daily meal budget
- Active weekdays in Sunday-to-Saturday order
- Optional planned allocations for non-meal categories

The planned meal budget counts matching dates in that calendar month. It is not a fixed four-week multiplication.

### Categories

New accounts receive these editable defaults:

- Meals (`meal`)
- Transportation (`general`)
- Education (`general`)
- Shopping (`general`)
- Subscriptions (`general`)
- Other (`general`)

Users may create more categories and rename defaults. A category has either `meal` or `general` type. Multiple meal categories are allowed. Meal-type categories contribute to actual meal spending.

A category with expenses or planned allocations cannot be deleted directly. The user must move its records to another category through a merge action. The merge and deletion occur in one database transaction.

Planned allocations apply only to general categories because the daily meal plan already reserves meal money.

### Expenses

Every expense has:

- User
- Category owned by that user
- Positive amount
- Expense date
- Optional description
- Created and updated timestamps

Creating, editing, or deleting an expense immediately updates dashboard and report results because summaries are calculated from source records. Historical expenses remain editable.

### Calculation rules

All calculations run in Laravel after candidate rows are selected with blind month tokens and decrypted. PostgreSQL cannot aggregate encrypted amounts.

Validated decimal strings are converted to integer centavos before encryption. Laravel performs addition, subtraction, and multiplication on integers, then returns decimal strings with two fractional digits.

```text
planned_meal_budget = daily_meal_budget × matching_budget_days_in_month
planned_other_total = sum(general planned allocations)
planning_balance = allowance − planned_meal_budget − planned_other_total

actual_meal_spent = sum(expenses in meal categories for month)
actual_other_spent = sum(expenses in general categories for month)
actual_spent = actual_meal_spent + actual_other_spent
actual_balance = allowance − actual_spent
```

Negative planning and actual balances are allowed and shown as overspending. Missing monthly budget data returns a clear `budget_not_configured` state rather than treating the allowance as zero.

Weekly summaries use Sunday 00:00 through Saturday 23:59:59 in `Asia/Manila`, based on `expense_date`. Since expense dates are date-only, no timestamp conversion is needed for expense membership.

### Monthly report and calendar

The report defaults to the current month and updates live as expenses change. A month selector loads current or historical months.

The calendar shows each date's total recorded spending. Selecting a date shows its expense rows and total. The same screen shows:

- Monthly allowance
- Actual monthly spending
- Actual balance
- Category totals
- Sunday-to-Saturday weekly totals

At month end, no separate snapshot is created. Historical reports remain derived from source records, so corrections remain accurate.

## Encryption and lookup design

### Key hierarchy

- Generate one random 32-byte DEK for each user.
- Wrap each DEK with the current KEK using Laravel's authenticated `AES-256-GCM` encrypter.
- Store only the wrapped DEK and KEK version in PostgreSQL.
- Keep current and previous KEKs in the application secret store for controlled rotation.
- Derive a separate per-user blind-index key from the DEK with HKDF and a fixed domain label. Never use ciphertext keys directly as HMAC keys.
- Keep a separate global identity-index key outside PostgreSQL for pre-login email and Google-subject lookup.
- Cache unwrapped DEKs only in process memory for the current request. Never serialize them into sessions, queues, logs, or shared caches.
- Store encrypted KEK backups in a separate secret vault with access controls distinct from PostgreSQL. Retain every KEK version still needed to unwrap a stored DEK.
- Maintain and test a recovery runbook that restores KEKs into an isolated application environment and verifies a sample wrapped DEK without exposing plaintext keys.
- Losing all copies of a required KEK permanently destroys access to every DEK wrapped by that version; the application must fail closed rather than generate a replacement key.

### Encrypted payloads

Each sensitive record uses one versioned encrypted JSON payload. The plaintext payload includes its record UUID, owner UUID, record type, schema version, and domain fields. Laravel validates those identity fields after decryption, which detects ciphertext copied into another record even though database relationships remain valid.

Financial tables disable normal plaintext Eloquent timestamps. Domain timestamps that must be returned by the API live inside the encrypted payload.

### Blind indexes

Keyed HMAC-SHA-256 tokens support only required equality lookups:

- Normalized email lookup and uniqueness
- Google subject lookup and uniqueness
- Per-user month lookup for budgets and expenses
- Per-user normalized category-name uniqueness

Tokens reveal equality but not the underlying value. Expense description search does not receive a blind index because tokenizing descriptions would leak repeated terms. The MVP decrypts candidate rows for the selected month or requested month range, then performs description matching in Laravel.

Date-range requests calculate the covered month tokens, query those months, decrypt the candidate rows, and apply exact date filtering in Laravel. Category filters may use the opaque category UUID relationship before decryption.

## Data model

### `users`

Use random UUID primary keys and store:

- `identity_payload` authenticated ciphertext containing name, email, password hash when present, verification state, `auth_version`, account timestamps, record identity, and schema version
- `email_lookup` keyed HMAC, unique
- `google_subject_lookup` nullable keyed HMAC, unique

No plaintext name, email, password hash, verification state, Google subject, or account timestamp is stored. Google-only users have no password hash inside the payload.

### `user_data_keys`

- `user_id` unique, cascading delete
- `wrapped_dek` authenticated ciphertext
- `kek_version`
- key lifecycle timestamps

The table never stores an unwrapped DEK.

### `email_verification_otps`

- `user_id` unique, cascading delete
- `encrypted_payload` containing the one-way OTP hash, expiry, failed attempts, last-sent time, record identity, and schema version
- `payload_version`

Delete the row after successful verification.

### `password_reset_otps`

- `user_id` unique, cascading delete
- `encrypted_payload` containing the one-way OTP hash, expiry, failed attempts, last-sent time, record identity, and schema version
- `payload_version`

Delete the row immediately after successful reset-OTP verification, before issuing the session-bound reset grant. Google-only users never receive a reset row.

### `monthly_budgets`

- random UUID `id`
- `user_id`
- `month_lookup` keyed HMAC
- `encrypted_payload` containing month start, allowance centavos, daily meal budget centavos, Sunday-to-Saturday budget days, record identity, and domain timestamps
- `payload_version`
- unique (`user_id`, `month_lookup`)

### `categories`

- random UUID `id`
- `user_id`
- `name_lookup` keyed HMAC
- `encrypted_payload` containing name, `meal` or `general` type, record identity, and domain timestamps
- `payload_version`
- unique (`user_id`, `name_lookup`)

### `budget_allocations`

- random UUID `id`
- `monthly_budget_id`
- `category_id`
- `encrypted_payload` containing planned amount centavos, record identity, and domain timestamps
- `payload_version`
- unique (`monthly_budget_id`, `category_id`)

The backend validates that allocation categories are general and owned by the same user as the budget.

### `expenses`

- random UUID `id`
- `user_id`
- `category_id`
- `month_lookup` keyed HMAC
- `encrypted_payload` containing amount centavos, expense date, optional description, record identity, and domain timestamps
- `payload_version`

Indexes support user/month and user/category/month candidate queries. Exact dates and amounts are never indexed because they are encrypted.

## API shape

All application endpoints use `/api/v1`. Authentication uses Sanctum's CSRF-protected session cookies.

### Authentication

- `POST /api/v1/register`
- `POST /api/v1/email/verify-otp`
- `POST /api/v1/email/resend-otp`
- `POST /api/v1/login`
- `POST /api/v1/logout`
- `POST /api/v1/password/forgot`
- `POST /api/v1/password/verify-otp`
- `POST /api/v1/password/reset`
- `GET /auth/google/redirect`
- `GET /auth/google/callback`
- `GET /api/v1/me`

### Budgets and dashboard

- `GET /api/v1/dashboard?month=YYYY-MM`
- `GET /api/v1/budgets/{month}`
- `PUT /api/v1/budgets/{month}`
- `GET /api/v1/summaries/weekly?week_start=YYYY-MM-DD`

### Expenses and categories

- `GET /api/v1/expenses`
- `POST /api/v1/expenses`
- `PATCH /api/v1/expenses/{expense}`
- `DELETE /api/v1/expenses/{expense}`
- `GET /api/v1/categories`
- `POST /api/v1/categories`
- `PATCH /api/v1/categories/{category}`
- `POST /api/v1/categories/{category}/merge`

### Reports

- `GET /api/v1/reports/monthly?month=YYYY-MM`
- `GET /api/v1/reports/monthly/calendar?month=YYYY-MM`

The monthly report may include calendar totals in one response if implementation proves that this is simpler and does not make the response unwieldy. No separate endpoint is required merely to preserve this draft shape.

## Validation, authentication, and authorization

### Input validation

- Use dedicated Laravel form requests for every write endpoint and complex filter request.
- Validate and authorize input before key access, encryption, or persistence.
- Read only the form request's validated allowlist. Reject unknown top-level keys and never pass request arrays directly to Eloquent mass assignment.
- Normalize emails once before computing blind indexes. Preserve the encrypted display form separately.
- Accept money only as a base-10 string with at most ten whole digits and two fractional digits. Reject exponent notation, signs, separators, `NaN`, and floating-point JSON numbers.
- Convert accepted money strings to non-negative integer centavos with explicit overflow checks.
- Require category names after trimming to be 1–80 characters and unique per user through the blind index.
- Limit expense descriptions to 500 characters after trimming.
- Require expense dates to be valid ISO `YYYY-MM-DD` calendar dates and not later than the current date in `Asia/Manila`.
- Require month parameters to be canonical `YYYY-MM` values.
- Require budget weekdays to be a unique, non-empty subset of integers `0` through `6`, displayed Sunday through Saturday.
- Validate that all referenced categories and budgets belong to the authenticated user and that allocation categories are `general` after decryption.
- Validate every decrypted payload against its expected record ID, owner ID, type, schema version, field types, and domain invariants before calculations or serialization.
- Use API resources with explicit output fields so ciphertext, blind indexes, key versions, password hashes, and internal metadata can never enter JSON responses.

### Account authentication

- Use Sanctum first-party cookie sessions, not bearer tokens in browser storage.
- Require CSRF protection for every state-changing browser request.
- Regenerate the session identifier after password login, Google login, and completed OTP verification.
- On logout, remove authentication state, invalidate the session, and regenerate the CSRF token.
- Store passwords with Laravel's current adaptive password hasher, encrypt the resulting hash inside the identity payload, and permit 12–128 characters without silently truncating them.
- Store an encrypted integer `auth_version` in the identity payload and copy it into each authenticated session. Reject a session when its version no longer matches.
- Require verified email middleware for every financial endpoint.
- Verify Google OAuth state and require a provider-verified email before creating or linking an account.
- Do not implement persistent “remember me” sessions in the MVP.
- Do not use PostgreSQL for application sessions. Use local file sessions during development and a production session store outside the PostgreSQL administrator boundary.
- Return one generic login failure for unknown email, wrong password, and unavailable identity decryption. Reveal verification status only after correct manual credentials establish a restricted verification session.
- When correct credentials belong to an unverified manual registration, create a restricted verification-only session and return `verification_required`; do not grant financial-route access.
- Seed default categories only after manual email verification or immediate verified Google signup.
- When verified Google identity matches an unverified manual registration, atomically remove the pending registration and all cascaded state before creating the new Google-only account with a fresh DEK.
- Return the same forgot-password response for unknown, Google-only, throttled, and eligible accounts.
- Allow password reset only when the decrypted identity payload already contains a manual password hash.
- Require successful reset-OTP verification before the reset form or reset endpoint is usable.
- Store the resulting reset grant only in the non-PostgreSQL session store; bind it to the session, user, current `auth_version`, purpose, expiry, and one-time use.
- Reject expired, missing, reused, wrong-purpose, wrong-session, and stale-`auth_version` reset grants.
- After password reset, increment `auth_version` so every previous session is rejected, consume the grant, invalidate the reset session, regenerate the CSRF token, and issue no automatic login session.
- Rate-limit registration, login, Google callback failures, verification OTP, reset OTP, and OTP resend by normalized identity token and source IP.

### Record authorization

- Apply `auth:sanctum` and verified-email middleware to all budget, category, expense, dashboard, summary, and report routes.
- Never accept `user_id` or owner identifiers from request bodies. Derive ownership from the authenticated session.
- Scope initial database selection by authenticated `user_id` before unwrapping keys or decrypting records.
- Use policies or scoped route binding for view, update, delete, and merge actions.
- Return `404` for missing and foreign-owned IDs so resource existence is not disclosed.
- Enforce same-owner relationships for budget allocations, category reassignment, and category merges inside the transaction.
- The MVP has no administrator role and no endpoint that can read another user's decrypted data.

## Error handling

- Use Laravel form requests for trust-boundary validation.
- Return consistent JSON validation errors and stable domain codes such as `budget_not_configured`, `otp_expired`, and `category_in_use`.
- Return `404` for another user's resource instead of revealing that it exists.
- Wrap category merges and budget-with-allocation updates in database transactions.
- Preserve submitted frontend values when validation fails and show field-level messages.
- Show a retry state for network failures without applying optimistic financial totals.
- Treat authentication-tag failures, record-identity mismatches, and missing key versions as security events. Return a generic unavailable response and never expose ciphertext or key details.
- Refuse writes if encryption or key wrapping fails; never fall back to plaintext.
- Treat missing rows and deleted ciphertext as unavailable data. Do not claim the MVP can distinguish malicious deletion from ordinary data loss.
- Detect valid-but-old payload versions when possible during normal migrations, but do not claim rollback detection against a database snapshot restored together with all database metadata.

## Security

- Require verified email middleware for all financial endpoints.
- Scope every query through the authenticated user.
- Use policies or scoped route binding for resource authorization.
- Hash passwords and OTPs; never log OTP values in production.
- Encrypt all personal and financial payloads in Laravel before persistence.
- Use a separate random DEK per user and authenticated encryption for both payloads and wrapped keys.
- Store KEKs, identity-index keys, and prior rotation keys outside PostgreSQL and backups.
- Use keyed HMAC blind indexes only for required equality queries; never use unsalted hashes of predictable values.
- Compare blind tokens and decrypted identity fields with constant-time comparisons where applicable.
- Use HTTP-only, secure, same-site cookies in production.
- Keep CSRF protection enabled for state-changing requests.
- Validate Google OAuth state and only trust a provider-verified email.
- Rate-limit login, registration, OTP issue, OTP verification, and OAuth callback failures.
- Reject category IDs, budget IDs, and expense IDs not owned by the session user.
- Use least-privilege PostgreSQL credentials and parameterized Eloquent/query-builder operations. Encryption does not replace SQL-injection prevention or authorization.
- Never include plaintext payloads, unwrapped keys, OTPs, passwords, OAuth responses, or decrypted report rows in logs or exception context.
- Document that a database-only administrator or database-only attacker can see schema, opaque IDs, relationships, record counts, blind-token equality, ciphertext/key versions, and key lifecycle timing. They cannot read protected values without application secrets.
- Document that compromise of the running Laravel process, production session store, or secret manager is outside this protection boundary and requires incident response and key rotation.
- Authenticate security-critical state by placing it inside encrypted payloads or deriving it with application-held HMAC keys. A database writer must not be able to replace a password hash, mark an email verified, forge a Google identity, or create a valid authenticated session using PostgreSQL writes alone.
- Accept that a database writer can delete rows or restore an older internally valid snapshot. External append-only audit anchoring and rollback prevention are deferred.
- Back up KEKs only in a separately controlled secret vault, retain version metadata, restrict recovery access, and test the recovery procedure before production use.

## Verification strategy

Backend feature tests provide the main proof because the backend owns financial behavior.

- Manual registration, OTP success, expiry, retry limit, and resend cooldown
- Google new-user creation and safe verified-email linking
- Login/logout and verified-route enforcement
- Cross-user access rejection for every resource type
- Monthly budget uniqueness and weekday validation
- Exact calendar-day meal budget counts, including short months and leap years
- Planned versus actual balance separation
- Sunday-to-Saturday week boundaries
- Expense CRUD and report recalculation
- Category seeding, rename, merge, and guarded deletion
- Numeric precision and overspending
- Raw-database assertions proving protected values never appear in plaintext
- Ciphertext tampering and cross-record ciphertext swap rejection
- Blind-index equality, uniqueness, and tenant separation
- KEK rotation by rewrapping DEKs without re-encrypting domain rows
- Single-user DEK rotation and complete re-encryption of that user's records
- Failure-closed behavior when keys, versions, or authentication tags are invalid
- Log assertions proving secrets and decrypted payloads are not emitted
- Database-write attack tests proving modified password state, verification state, OTP state, Google identity metadata, blind tokens, and wrapped DEKs cannot produce an authenticated account or decrypted record
- Password-reset tests for arbitrary registered email domains, generic request responses, OTP expiry, retry limits, resend cooldown, OTP single use, reset-page gating, reset-grant binding and expiry, password replacement, and session invalidation
- Password-reset rejection tests proving Google-only accounts cannot create a manual password while manually created Google-linked accounts remain eligible
- Direct reset-endpoint tests proving that email plus password, OTP plus password, and forged or reused grants cannot bypass the required OTP-verification step
- Google-collision tests proving that a verified Google login replaces an unverified attacker-known manual registration instead of preserving its password or DEK
- Verification-resume tests proving correct credentials restore a restricted OTP session while wrong credentials reveal no account or verification state
- Tests proving unverified registrations cannot own financial data and receive default categories only after verification
- Session configuration tests proving the production session driver does not use PostgreSQL
- Disaster-recovery test that restores a retained KEK version and decrypts a sample fixture in an isolated environment
- Explicit tests documenting that row deletion and complete database-snapshot rollback are outside the MVP guarantee

Frontend checks are deferred with frontend implementation. After backend completion, frontend checks will cover protected routing, forms, report rendering, calendar selection, mobile layout, and visible error states. A later end-to-end smoke path will cover signup verification, monthly setup, expense entry, and report appearance.

## Builder decisions left open

- Exact shadcn/ui components and visual tokens, while preserving the approved report hierarchy.
- Whether the monthly report and calendar use one API response or two.
- Whether category management is a standalone screen or a section within settings.
- Exact mail transport for deployed OTP delivery; local development may use Laravel's log mailer.
- Pagination limits and debounce timing for expense search.
- Production secret-manager vendor and KEK rotation schedule.

These decisions may not expand scope or weaken correctness, privacy, accessibility, or validation.
