# Signup and Google OAuth data-flow audit

Scope: signup fields, transport, validation, encrypted persistence, OTP verification, Google identity creation/linking, and resulting browser session. This audit does not cover unrelated application features.

## Findings and implementation status

The user requested this audit before additional fixes and subsequently authorized implementation. The findings below retain the evidence that motivated the changes. These fixes are packaged as v1.1.1; production sign-up still requires configuration and live verification.

| Priority | Finding | Evidence and status | Next action |
| --- | --- | --- | --- |
| P1 | Production account encryption configuration is incomplete | Render's service variable list lacks the required wrapping/index keys. PostgreSQL tests reproduced missing-key registration failure. A safe-error patch exists locally; no production keys were changed. | Reconfirm the production database/key history, provision the required initial keys if appropriate, deploy and retry signup. |
| P1 | Production Google callback rejects OAuth state | User supplied `oauth_state_invalid` from a fresh Vercel-started attempt. The exact cookie/session failure has not been reproduced or isolated. Existing local recovery changes do not establish a root-cause fix. | Observe one fresh redirect/callback sequence, cookie delivery and server session persistence without replaying an authorization code. |
| P2 | Signup normalizes untrusted field types before validation | Sending an array-valued name reproduced a 500 with `Array to string conversion`, rather than 422. The same unsafe cast existed for email. | Fixed locally: only strings are normalized. PostgreSQL regression now confirms array-valued name and email are rejected with 422 and no account/mail. |
| P2 risk | Concurrent Google account creation/linking lacks a controlled collision path | Injecting the unique-constraint exception at the transaction boundary reproduced an uncontrolled 500. A true simultaneous-request race was not reproduced. | Fixed locally: map unique-constraint collisions to the existing safe `google_auth_unavailable` validation error after transaction rollback. Callback regression passes and confirms no raw database details escape. |
| P3 | Full-name character limits differ for supplementary Unicode characters | Browser maxlength counts UTF-16 units; Laravel string length counts Unicode characters. | Fixed locally: permit up to 200 UTF-16 units in the input and enforce 100 Unicode characters in the shared frontend validation. Boundary regression passes. |

Earlier fixes cover CSRF-cookie checks, proxy-response validation, storage failures, repeated submissions, SMTP rollback, stale verification sessions and browser OAuth recovery. Current frontend tests passed (14); frontend build and lint passed with one existing Fast Refresh warning. Current focused PostgreSQL registration, Google identity/callback, reliability, configuration and CORS tests passed (25 tests, 172 assertions). An additional test using real Socialite state logic passed (1 test, 13 assertions), with only its outbound HTTP exchange mocked. Local Brave manual registration/OTP/logout/login passed. The earlier full PostgreSQL run also passed (86 tests, 673 assertions); the new malformed-entry, collision and real-state regressions were verified separately in the focused runs. Through the running Vite proxy to the isolated Laravel/PostgreSQL backend, missing CSRF returned 419 and array-valued name/email each returned 422 with the correct field error and trusted CORS headers.

Approved Render inspection confirmed file-backed sessions on an ephemeral web instance. Host-only cookie scope, root cookie path and session encryption are configured correctly. Warm anonymous Vercel requests can preserve state; a transient cold-start interval also produced 503 responses. The reported browser failure has not been reproduced in a complete fresh Google consent flow. Shared Redis sessions address loss of web-instance session files without disabling state validation. The image now enables the standard PhpRedis extension. With explicit approval, the free `budget-planner-sessions` service was created in Singapore and confirmed available with external internet access blocked. The user chose manual entry of encryption keys. Connecting the backend to Redis, encryption-key provisioning, image build and deployment remain outstanding. No custom session handler, PostgreSQL session table or browser-stored bearer token was introduced.

## Manual signup contract

| Boundary | Data and expected behavior | Evidence |
| --- | --- | --- |
| `AuthPage` form | `name`, `email`, `password`, `password_confirmation`; name/email required, password 12–128 Unicode characters and matching confirmation | Frontend validation and transport regressions; local Brave acceptance |
| `postAuth` / `apiRequest` | Initialize `/sanctum/csrf-cookie`; require 204 and readable XSRF cookie; POST JSON to `/api/v1/register` with credentials and `X-XSRF-TOKEN` | Frontend request assertions; missing-cookie and HTML-fallback tests |
| Vite / Vercel | Relative API, Sanctum and Google paths proxy to Laravel; local backend stays separate from Render | Proxy source inspection; local Brave test; deployed anonymous CSRF continuity check |
| `RegisterRequest` | Normalize string name/email only; enforce types, name max 100, email max 254, password 12–128 and confirmation; reject unknown fields | Normal registration and malformed-name/email regressions pass |
| `RegistrationService` | Compute keyed email lookup; reject duplicate email; transaction creates account, wrapped data key, encrypted identity and encrypted OTP | Registration, encryption and rollback tests |
| Email delivery | Send six-digit OTP; transport failure rolls back initial signup; failed resend preserves existing OTP and cooldown | Mail transport failure regressions; loopback SMTP browser acceptance |
| Response/session | Return 201 `verification_required`; login pending account, regenerate session and store auth version | Registration/controller tests and browser navigation |
| OTP | String of six digits, preserving leading zeros; ten-minute validity, five failed attempts, sixty-second resend cooldown | Existing OTP feature tests and frontend string-payload test |
| Verification | Check current auth version; lock OTP row; mark verified, seed categories once, delete OTP; repeated verification succeeds | Verification/reliability tests and Brave invalid/correct code acceptance |
| Account response | `/api/v1/me` returns only `id`, `name`, `email`, `email_verified`; frontend checks response shape | Resource inspection, frontend response tests and subsequent local login |

Passwords are hashed before identity encryption. Provider tokens, plaintext passwords and OTPs are not persisted in account/OTP rows. Browser storage holds only the resend timestamp; server cooldown enforcement remains authoritative.

## Google contract

1. The Google button navigates to `/auth/google/redirect`. It uses a synchronous guard against repeated clicks. Laravel Socialite stores a state value in the browser session; OAuth responses are non-cacheable.
2. Google returns to the configured callback through the same frontend proxy. Socialite validates state before exchanging the authorization code. The application does not disable state validation or replay user callback URLs.
3. `GoogleAuthenticationService` requires a verified valid email, a nonempty subject, and a valid name. It derives keyed subject/email lookup indexes. A returning subject reuses its account. A verified manual account with the same email is linked while preserving its password. A matching unverified manual account is replaced with a verified Google account. Transactions protect these persistence changes.
4. A new Google account has an encrypted identity, a wrapped data key and default categories. Access/refresh tokens are not stored. Successful callback regenerates the browser session, sets its auth version and redirects to the frontend dashboard.
5. JSON callback failures retain typed status codes. Browser cancellation, invalid state, provider connection failure and invalid identity return to signup with a whitelisted notice. Error content does not echo provider exceptions or authorization codes.

Google creation/linking and callback outcomes have backend regression coverage using a provider test double. This does not prove the production Google consent round trip. The reported Vercel state failure remains open pending a fresh attempt after deployment and inspection of session persistence across that attempt.

## Confirmed deployment blocker

Render's service environment variable list lacked the two data-encryption keys required by both signup methods. Missing-key registration failed with 500 before the patch; the new exception returns a safe configuration-unavailable 503. Keys prepared in ignored local configuration have not been transmitted to Render. See [production configuration findings](2026-11-18-production-auth-configuration.md).

## Verification limits

Local acceptance uses PostgreSQL in a dedicated QA database and loopback email capture. No existing database is reset. CORS permits only the configured frontend origin with credentials; preflight tests cover trusted and untrusted origins. A signed-out `/me` returning 401 is expected, not evidence of a failed signup.

Production fixes require deploying the changed code and resolving the missing encryption configuration. Actual production SMTP delivery and a complete fresh Google round trip remain unverified. A separate final reviewer could not run because its usage limit was reached; the primary agent performed the final source review.
