# Sign-up and implemented workflow audit

Date: 2026-11-18 (Asia/Manila)

## 1. Executive summary

**Readiness: Not Ready for Release for browser sign-up.** Laravel implements manual registration, email verification, password sessions, Google OAuth, and password recovery. React currently renders only the public landing page. Its sign-up links and the backend's Google success destination therefore do not lead to implemented account screens.

Current verification: 69 backend tests passed (570 assertions), 2 frontend helper tests passed, frontend production build passed, and lint completed with one existing Fast Refresh warning. These checks do not demonstrate a real Google authorization round trip, mail delivery, production cookie forwarding, or browser sign-up.

Scope: project structure, authentication source/configuration/contracts/tests, frontend entry points, and an inventory of implemented financial workflows. Financial workflows received existing-suite verification rather than an exhaustive independent source/security audit. No production requests, migrations, credential changes, dependency installations, or product-code changes were performed. Existing working-tree changes were preserved.

## 2. Project overview

| Location | Responsibility | Observed implementation |
| --- | --- | --- |
| `frontend/src/App.tsx`, `App.css` | Public React interface | Student landing page; no pathname routing or account screens |
| `frontend/src/lib/api.ts` | Browser API adapter | Relative API requests, cookies, CSRF header, Google navigation helper |
| `frontend/tests/api.test.ts` | Frontend tests | Two mocked transport/helper tests |
| `frontend/vite.config.ts` | Local serving | React/Tailwind plugins and alias; no backend proxy |
| `frontend/vercel.json` | Hosting routing | API, Sanctum and Google rewrites to Render, followed by SPA fallback |
| `backend/routes/api.php`, `routes/web.php` | API and browser routes | Versioned JSON API and session-based Google redirect/callback |
| `backend/app/Http` | HTTP boundary | Controllers, validation, resources, session-version and verified-identity middleware |
| `backend/app/Services/Auth` | Authentication workflows | Registration, sessions, Google, verification OTP, password reset |
| `backend/app/Security` | Encrypted data access | Identity encryption, blind indexes, per-user keys and key rotation |
| `backend/app/Services/{Budgets,Categories,Expenses,Reports}` | Financial workflows | Budget planning, category management, expenses and reports |
| `backend/tests` | Server verification | Unit/feature tests; PostgreSQL compatibility tests excluded from default suite |
| `backend/docs/api/openapi.yaml`, `backend/postman` | API handoff | OpenAPI and Postman assets |
| `.superpowers/sdd`, component `docs/superpowers` | Work records | Prior design/implementation ledgers; not evidence of current runtime behavior |

Declared dependencies: React 19, TypeScript 7, Vite 8, Tailwind 4, Laravel 13, Sanctum 4 and Socialite 5. Host tools used: PHP 8.5.6 and Node 26.5.0. No new library is necessary for sign-up.

### Workflow inventory

| Workflow | Backend behavior | Frontend status / evidence limits |
| --- | --- | --- |
| Manual registration | `POST /api/v1/register`; name, normalized email, password and confirmation; creates encrypted identity and restricted session; returns 201 `verification_required`; sends OTP | Missing form and orchestration |
| Email verification | Authenticated verify/resend endpoints; six-digit OTP, 10-minute expiry, five failed attempts, 60-second resend cooldown; success verifies identity and seeds six categories | Missing OTP screen, resend handling and expired-session recovery |
| Password sign-in | Login regenerates session; distinguishes authenticated and verification-required states; generic invalid-credential response | `/login` screen missing |
| Google sign-up/sign-in | `/auth/google/redirect` → Socialite callback → session → frontend `/dashboard`; requires provider-verified email; encrypted identity and categories created for new users | Helper exists, but no button, session bootstrap or destination screen |
| Google account linking | Existing Google subject reuses account; matching verified manual email links while preserving password; matching unverified manual account is deleted/recreated as Google-only | Covered by mocked/service tests; actual provider round trip unexecuted |
| Session identity/logout | `/me` returns `data` containing id/name/email/email_verified; logout invalidates session; protected financial routes enforce session auth version and verified identity | No account state or logout UI |
| Password recovery | Generic forgot response; OTP verification yields a session-bound, single-use reset grant; reset changes hash/auth version and invalidates session | No recovery screens; outside requested sign-up scope |
| Category management | List/create/update/delete/merge services and endpoints; default seeding after verification or Google creation | API implemented; no management UI |
| Monthly budget | Month-based read/update; allowance and meal planning calculations | API implemented; landing values are explicitly illustrative |
| Expenses | List/create/update/delete with account ownership controls in backend architecture | API implemented; no expense UI |
| Dashboard and reports | Dashboard, monthly reports and Sunday–Saturday weekly reports | API implemented; no application dashboard/reports UI |
| Key lifecycle | Security services and console commands for encrypted storage and rotation | Default-suite security tests passed; operational recovery/rotation and PostgreSQL not exercised here |

Primary evidence: `backend/routes/api.php`, `backend/routes/web.php`, `backend/app/Services/Auth/*.php`, `backend/app/Http/Requests/Auth/*.php`, `backend/app/Http/Resources/UserResource.php`, `backend/tests/Feature/Auth/*.php`, and the frontend files listed above.

## 3. Test execution summary

| Measure | Count | Notes |
| --- | ---: | --- |
| Automated tests executed | 71 | Backend 69; frontend 2 |
| Passed | 71 | Current execution |
| Failed | 0 | No automated test failures |
| Blocked automated cases | 0 | Selected commands all ran |
| Planned integration checks not executed | 4 | Real Google round trip, real email delivery, production proxy/cookies, PostgreSQL compatibility suite; case counts not enumerated |
| Coverage | Not measured | No percentage claimed |

Commands from component directories:

- Backend `php artisan test --compact`: 69 passed, 570 assertions, 11.98 seconds. Default configuration uses in-memory SQLite, array mail/session/cache and excludes `tests/Feature/PostgreSQL`.
- Frontend `npm test`: 2 passed, 0 failed. Fetch and window navigation are mocked; this does not test the actual Vercel proxy.
- Frontend `npm run lint`: completed; existing `react(only-export-components)` warning in `src/components/ui/button.tsx:66`.
- Frontend `npm run build`: passed TypeScript and Vite compilation.

## 4. Defect summary

These are deterministic source findings, not browser reproductions. Missing screens were explicitly deferred by the earlier landing-page design; they are release blockers for the newly requested feature rather than regressions in that earlier scope.

| ID | Severity | Priority | Finding | Verification |
| --- | --- | --- | --- | --- |
| SIGNUP-001 | High | P1 | Account routes render landing content | Deterministic code review |
| SIGNUP-002 | High | P1 | Local relative auth/API paths have no backend proxy | Deterministic code review of supplied Vite setup |
| SIGNUP-003 | Low | P2 | OpenAPI success statuses disagree with auth controllers | Deterministic code review |

## 5. Detailed bug reports

### SIGNUP-001: Account routes render landing content

- Severity/Priority: High / P1.
- Status: Confirmed — deterministic code review; runtime browser reproduction not performed.
- Affected area: `frontend/src/App.tsx`, `frontend/src/main.tsx`; Google destination in `backend/config/services.php`.
- Preconditions: Serve the current frontend with SPA fallback.
- Reproduction: Follow a landing-page `/signup` link; separately navigate to `/dashboard`, the configured Google success destination.
- Expected: Registration UI at `/signup`; an authenticated destination after Google success.
- Actual: The React entry renders the same landing component for every pathname; no form, Google button, OTP step or dashboard is selected.
- Evidence: `App.tsx` unconditionally returns landing markup; `main.tsx` mounts App; `services.php` appends `/dashboard` to FRONTEND_URL.
- Impact: Browser users cannot manually register or start Google authentication through the interface; Google success has no account destination.
- Root cause: Account screens and routing were deferred in the previous landing-page scope.
- Recommendation: Add sign-up, verification and a minimal authenticated destination; check session identity before showing authenticated content.
- Regression: Cover direct navigation and refresh, manual registration → verification, and Google callback → authenticated session destination.

### SIGNUP-002: Local relative auth/API paths have no backend proxy

- Severity/Priority: High / P1.
- Status: Confirmed — deterministic code review for the documented separate-server Vite setup; not a claim about production.
- Affected area: `frontend/vite.config.ts`, `frontend/src/lib/api.ts`.
- Preconditions: Run Vite on its frontend port and Laravel on port 8000 with no external reverse proxy.
- Reproduction: Call `initializeCsrf()`, `apiRequest('/register', ...)`, or `startGoogleAuthentication()` from Vite.
- Expected: Requests reach Laravel and preserve the stateful browser session.
- Actual: Helpers target the Vite origin; no Vite backend proxy exists. Vercel rewrites are deployment configuration and are not executed by Vite.
- Evidence: Relative paths in `api.ts`, absent `server.proxy` in `vite.config.ts`, separate rewrites in `vercel.json`.
- Impact: Local end-to-end sign-up cannot use the existing helpers successfully in this setup.
- Root cause: Production routing was configured without a matching local development proxy.
- Recommendation: Proxy `/api`, `/sanctum` and `/auth/google` locally; document matching OAuth callback URL and stateful host/port settings.
- Regression: Test CSRF-cookie acquisition, registration and callback cookies through the actual local proxy.

### SIGNUP-003: OpenAPI success statuses disagree with auth controllers

- Severity/Priority: Low / P2.
- Status: Confirmed — deterministic code review.
- Affected area: `backend/docs/api/openapi.yaml`; SessionController, PasswordResetController and EmailVerificationController.
- Preconditions: Build a client against the supplied OpenAPI contract.
- Reproduction: Compare documented successful logout/reset/resend statuses with the controller responses.
- Expected: Documentation describes the implemented success statuses and bodies.
- Actual: Logout and password reset are documented as 204 but return 200 JSON. OTP resend is documented as 202 but returns 200 JSON.
- Evidence: Controller `response()->json(...)` defaults to 200 in all three actions.
- Impact: Strict/generated clients and acceptance tests can misclassify successful responses.
- Root cause: Contract and implementation have drifted.
- Recommendation: Reconcile documentation with the chosen API behavior; consume actual response contracts during sign-up implementation.
- Regression: Add contract assertions for these action statuses and response bodies.

## 6. Security and performance findings

### Controls demonstrated by current tests

The passing backend suite includes tests for identity/OTP encryption, verified Google email requirements, invalid OAuth state rejection, verified-account linking, generic credential failures, OTP expiry/attempt/cooldown rules, password-reset grant binding, stale-session rejection, financial authorization boundaries and encrypted storage. Google tests use mocked provider identities; framework tests do not establish browser CSRF enforcement or production cookie behavior.

### Static findings and integration risks

- Google callback catches invalid state and returns JSON 400. It has no explicit return-to-SPA handling for user cancellation/provider failures. This is an error-recovery gap for the browser workflow; runtime provider-denial behavior was not exercised.
- Google tests cover service creation/linking/replacement and callback rejection, but do not cover a successful callback establishing a cookie session, `auth_version`, frontend redirect and subsequent `/me` access together.
- Same-origin forwarding exists in Vercel configuration. Whether the actual OAuth redirect URI, cookie domain/secure/SameSite settings, and Sanctum stateful hosts preserve the session across the deployed round trip remains unverified. Environment secrets were not read.
- The Sanctum default host list does not explicitly include Vite's port 5173; local configuration must include the actual frontend host and port. This is a configuration requirement, not proof of a misconfigured running environment.
- Concurrent first-time Google callbacks for the same identity have no explicit unique-constraint recovery in GoogleAuthenticationService. Database uniqueness prevents duplicates, but user-facing behavior under races is unverified.
- Root README still says the frontend displays the starter screen; current source is the student landing page. Refresh the setup/status wording when implementing sign-up.
- No performance workload or benchmark was run; no performance defect or latency claim is made.

### Unexecuted checks

Real Google consent/cancellation and callback cookies; email delivery through the configured mail service; deployed Vercel/Render routing; PostgreSQL-specific compatibility; browser accessibility/responsive checks for the proposed new screens; advisory scanning and load testing. No credentials or deployment changes were requested for this audit.

## 7. Recommendations

1. Build the confirmed combined sign-up screen: manual name/email/password/confirmation and a Google button using existing services.
2. Finish the manual flow with OTP verification, resend cooldown, recoverable errors, and a verified destination. Add session bootstrap so refresh and already-authenticated visitors behave correctly.
3. Add the local proxy and document matching Google/Sanctum configuration. Keep credentials and provider tokens on the backend.
4. Cover successful Google callback/session continuity and cancellation handling. Verify a real browser/provider round trip before calling OAuth fully validated.
5. Reconcile OpenAPI responses and stale setup documentation. Implement broader login/recovery and financial screens as separately scoped work.

## 8. Release readiness

**Not Ready for Release** for the requested browser sign-up feature. Missing account UI/routing and local backend forwarding are confirmed blockers despite green existing tests. The verdict can change after combined sign-up and verification are implemented, relevant regression checks pass, and real OAuth/session continuity is verified in the intended environment.

## Implementation follow-up — same session

The report above records the pre-implementation baseline. Subsequent authorized frontend work added manual/Google entry at `/signup`, existing-account login, OTP verification/resend, a minimal session-checked account destination and logout. Vite now forwards API/Sanctum/Google paths locally. SIGNUP-001 is addressed for these account routes, and SIGNUP-002 is addressed in local configuration; actual provider/cookie continuity still needs the configured environment. SIGNUP-003 remains backend documentation debt. No backend implementation or credential/deployment configuration was changed.

Latest frontend check: 7 tests passed, production build passed, lint completed with the existing button-component Fast Refresh warning. A loopback memory-only fixture demonstrated registration → verification → account-success and validation feedback. This is not a live Laravel/Google/mail result. Responsive/logout browser checks were interrupted by browser session resets and are not counted as fully verified. The broader design handoff records unfinished Figma work and its quota blocker.
