# Production auth diagnosis — 2026-11-18

Frontend: https://budget-management-app-lovat.vercel.app

Backend proxy destination: https://budget-planner-backend-dp6b.onrender.com

## Confirmed findings

1. Manual sign-up's first-visit 419 is consistent with missing stateful frontend recognition, not a demonstrated session timeout. Public GET `/api/v1/health` through the Vercel proxy with the real Vercel Origin/Referer returns 200 with no session cookies. The same public GET with `http://localhost` Origin/Referer returns XSRF-TOKEN and laravel-session cookies. Both responses are cache MISS with `no-cache, private`. This isolates the stateful-domain policy. Sanctum only installs StartSession for recognized frontend origins. RegistrationController explicitly aborts with 419 if the request has no session.
2. Public GET `/sanctum/csrf-cookie` returns 204 and host-only XSRF/session cookies with a two-hour Max-Age. Successful CSRF-cookie initialization does not prove that subsequent API requests run session middleware. Encrypted cookie values are randomized; comparing their ciphertext across responses is not a valid session-continuity test.
3. Public GET `/auth/google/redirect` sends `redirect_uri=http://localhost:8000/auth/google/callback` to Google. This is inappropriate for the deployed browser flow and matches the user's redirect_uri_mismatch screenshot. Existing `/auth/google/:path*` proxy routing supports a callback on the Vercel origin, which also keeps the OAuth state cookie on the same host.

These checks sent only anonymous GET requests. No registration, login, verification, provider consent, account creation or real user data submission was performed. Cookie values and OAuth state values were not retained in this report. Live Render environment and Google Console configuration were not edited.

## Required production configuration

In the Render backend service's environment settings, set or reconcile these values:

```dotenv
APP_URL=https://budget-planner-backend-dp6b.onrender.com
FRONTEND_URL=https://budget-management-app-lovat.vercel.app
SANCTUM_STATEFUL_DOMAINS=budget-management-app-lovat.vercel.app
GOOGLE_REDIRECT_URI=https://budget-management-app-lovat.vercel.app/auth/google/callback
SESSION_SECURE_COOKIE=true
```

SANCTUM_STATEFUL_DOMAINS takes a hostname without scheme or path. Preserve any other intentionally supported first-party origins when reconciling an existing list. FRONTEND_URL is the app's base URL, without `/signup` or `/dashboard`, because services.google.frontend_redirect appends `/dashboard`.

Preserve host-only cookies: keep SESSION_DOMAIN unset/null rather than setting it to the Render hostname. Current live cookies are already host-only. Do not disable CSRF, make the session cookie readable to JavaScript, or enable wildcard stateful domains. Keep the existing session store and encryption keys unchanged; session-store durability was not established by these checks.

In the Google Cloud OAuth web client used by the backend, add this exact **Authorized redirect URI**:

```text
https://budget-management-app-lovat.vercel.app/auth/google/callback
```

It must match GOOGLE_REDIRECT_URI, including scheme, hostname and path. Google reference: https://developers.google.com/identity/protocols/oauth2/web-server#authorization-errors-redirect-uri-mismatch

Restart/redeploy the backend to apply environment changes; if configuration was cached, clear/rebuild it in the owning deployment workflow. Do not rotate credentials or run a migration merely to resolve these URL/host settings.

## Verification after deployment

1. Repeat GET `/api/v1/health` with the real Vercel Origin/Referer: it should now receive session middleware/cookies.
2. Inspect GET `/auth/google/redirect` without following to Google: redirect_uri should be the Vercel callback above.
3. In the browser, initialize CSRF, submit manual registration with a password satisfying the 12–128 character rule, verify the emailed code, and confirm `/api/v1/me` identifies the account. This creates a real account and must be done deliberately.
4. Complete Google consent and verify OAuth state/session continuity and the frontend account destination.

The local frontend message now says it could not confirm the browser session instead of claiming it expired. A focused regression test covers that wording. This improves diagnosis but does not substitute for the production configuration changes above.

## Follow-up investigation and fixes

The user applied the public URL/stateful-domain changes. A subsequent anonymous CSRF continuity check through Vercel returned 419 without a token and the expected unauthenticated 401 with the matching token. This establishes continuity for that isolated request sequence; it does not prove a complete Google round trip.

Render runtime access logs confirm registration requests returned 500. The Render service environment variable-name list did not contain `DATA_SECURITY_KEK_V1` or `DATA_SECURITY_IDENTITY_INDEX_KEY`. Registration requires both before storing the encrypted account. Missing-key tests reproduced the 500 against PostgreSQL. The fix returns a safe 503 with `account_configuration_unavailable` and logs the configuration category without secret values.

The configured PostgreSQL database contained zero users and zero user data keys when checked. Initial independent encryption keys were prepared in the ignored local `backend/.env`; their values were not printed or committed. No Render environment settings were changed. Before provisioning production, reconfirm that the deployment uses this empty database and preserve any existing production encryption keys. Do not generate replacement keys for a database containing encrypted accounts.

Required additional Render settings:

```dotenv
DATA_SECURITY_CURRENT_KEK_VERSION=v1
DATA_SECURITY_KEK_V1=<existing prepared local value>
DATA_SECURITY_IDENTITY_INDEX_KEY=<existing prepared local value>
```

These are different keys, each a `base64:`-prefixed 32-byte random value. `APP_KEY` is separate and must remain unchanged. Configure stderr logging through the deployment workflow if Laravel exceptions are not visible in Render logs.

Local Brave acceptance used a dedicated PostgreSQL QA database and loopback SMTP capture. Registration, incorrect OTP rejection, correct OTP verification, logout, and subsequent login passed. The existing application database was preserved. Google credentials are disabled in this isolated QA server; provider behavior is covered by mocked backend regressions, not a real local Google consent flow.

The latest failed Google attempt started on Vercel, according to the user. Its state-loss cause remains unconfirmed. The patch retains Socialite state validation, prevents repeated Google-button clicks, marks OAuth redirects non-cacheable, and redirects browser failures to a recoverable signup notice. Never replay a callback URL or reuse an authorization code. A fresh Google round trip after backend deployment remains required.

CORS now allows only the origin derived from `FRONTEND_URL`, with credentials and explicit methods/headers. Trusted and untrusted-origin preflight regressions cover registration and CSRF initialization. Production frontend traffic should continue using relative URLs through the Vercel proxy.

Run backend tests from `backend` with `php tests/Support/postgres-qa.php --test`. The helper creates a separate uniquely named PostgreSQL database and never resets the configured application database. QA databases are retained for inspection. For browser QA, run `node frontend/tests/laravel-browser.mjs` from the repository root. No SQLite is used by these workflows.

## Session persistence follow-up

With explicit approval, only `SESSION_DRIVER`, `SESSION_DOMAIN`, `SESSION_PATH` and `SESSION_ENCRYPT` were inspected in Render. The session driver is file-backed, cookies are host-only at `/`, and session encryption is enabled. File sessions reside on the ephemeral web instance and are lost when that instance is replaced. This is a confirmed deployment weakness; it does not establish that a restart caused the specific user attempt.

After a transient 503/cold-start interval, anonymous Vercel checks returned a 204 CSRF response and fresh 302 Google redirects with the correct callback URI. A single fresh synthetic callback, using its own cookies/state and an intentionally invalid test-only code, passed state validation and reached a 500 on the currently deployed error path. No user code was replayed and no account was created. The reported browser state rejection is therefore not reproduced on every request.

The project security design requires production sessions outside the PostgreSQL administrator boundary. Preserve that policy: use Laravel's existing Redis session driver with a separate shared Redis/Valkey service, rather than adding PostgreSQL session tables or cookie-only sessions. The Render project currently lists only the backend web service; an externally hosted Redis service has not been ruled out.

The Dockerfile now installs and enables the standard PhpRedis extension and checks it during image build. Docker is unavailable on the workstation, so the image build remains unverified here. A healthy Redis service must exist before switching the production driver. Required configuration after the patched image is deployed:

```dotenv
SESSION_DRIVER=redis
SESSION_CONNECTION=default
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_PATH=/
REDIS_CLIENT=phpredis
REDIS_URL=<provider connection URL, stored only in Render>
LOG_CHANNEL=stderr
```

Keep `SESSION_DOMAIN` unset/null and preserve `APP_KEY`, `APP_NAME` and the Redis key prefix. Do not flush shared Redis data. If Redis is external, use its provider-supported TLS connection. Do not switch the driver until the connection and runtime extension are ready. Existing file-backed sessions will need a fresh sign-in after the switch; old callback URLs must not be reused.

Production backend configuration and source changes have not been applied. Configure Redis and the initial account-encryption keys through the owning deployment workflow, deploy the code, then complete fresh manual signup/OTP and Google consent tests. A free web instance can still have cold-start availability delays; shared session storage prevents its local filesystem from being the only copy of OAuth state.

The user approved creation of `budget-planner-sessions` in Singapore, in the same Production project as the backend. The instance is now available on the free $0/month plan, 25 MB and 50 connections, with no persistence and `noeviction` selected. Its dashboard is https://dashboard.render.com/r/red-dbuoj8om7kps73d24cj0 . External internet traffic is blocked by its inbound rules. This keeps sessions outside web-instance files but the free Redis service can lose them on its own restart; a persistent paid plan is a separate choice. Before adding initial encryption keys, confirm the Render database connection matches the configured PostgreSQL database, which was rechecked as having zero users and zero user data keys. Do not replace keys for an existing encrypted database.

## Manual Render setup selected by the user

The user chose to enter encryption configuration manually. No production database identifiers were revealed or compared, no encryption keys were transmitted, and the backend service environment has not been edited by the agent.

1. Review and deploy the source changes through the existing `main` deployment workflow for Render and Vercel. Confirm the Render image build succeeds, including its PhpRedis extension check. Docker is unavailable locally, so this build is an outstanding deployment gate.
2. In the production PostgreSQL database, verify that there are no existing encrypted users/data keys before initializing keys. If encrypted accounts exist, recover their original keys instead. The local configured database was empty, but its identity has not been compared with Render's hidden database configuration.
3. In Render's **budget-planner-backend → Environment**, copy `DATA_SECURITY_KEK_V1` and `DATA_SECURITY_IDENTITY_INDEX_KEY` from the ignored local `backend/.env`, and set `DATA_SECURITY_CURRENT_KEK_VERSION=v1`. The two key values are different and must remain private. Preserve `APP_KEY`; do not regenerate any existing production keys.
4. In **budget-planner-sessions → Connections**, copy the **Internal Redis URL** directly into the backend's `REDIS_URL` environment variable. Do not post the URL or credentials in chat, and keep external inbound access blocked.
5. After the patched image and Redis service are ready, set `SESSION_DRIVER=redis`, `SESSION_CONNECTION=default`, `REDIS_CLIENT=phpredis`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `SESSION_PATH=/`, and `LOG_CHANNEL=stderr`. Preserve host-only `SESSION_DOMAIN` and the existing `APP_NAME`/Redis prefix. Leave PostgreSQL as the domain-data database; no session migration is required.
6. Save and redeploy the backend. Start a new browser sign-in from the Vercel Google button; existing file sessions and old callback URLs cannot be carried over to the new store. Verify manual registration, real email/OTP delivery, a fresh Google consent round trip and `/api/v1/me`. These production acceptance steps remain outstanding.
