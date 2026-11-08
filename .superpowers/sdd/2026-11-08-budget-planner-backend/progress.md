# SDD ledger — plan: backend/docs/superpowers/plans/2026-11-08-budget-planner-backend.md

Ruling: Work in current workspace with a manual ledger — folder is not a Git repository, so worktrees and SDD helper scripts cannot operate — cost if wrong: changes are not isolated and cannot be recovered from commits.
Ruling: Skip every commit step — user authorized building but did not authorize Git initialization — cost if wrong: task checkpoints exist only in files and this ledger.
Ruling: Reorganize the workspace into root `.superpowers/`, `backend/`, and `frontend/` with root Git metadata — user explicitly requested Laravel and React separation; the verified Git metadata was restored to the root so both applications remain in one repository — cost if wrong: tracked backend paths now appear as moves until the user authorizes staging.
Ruling: Remove Laravel's duplicate Vite/Tailwind scaffold — the standalone React project owns all browser assets and tooling; backend keeps only API/public entry files and mail Blade templates — cost if wrong: server-rendered Laravel UI would require restoring a separate asset pipeline.
Pre-flight: Tasks 1→2: Laravel API baseline consumed by security services; signatures align.
Pre-flight: Tasks 2→3: keyring, blind-index, payload, and user-key signatures align with identity registration.
Pre-flight: Tasks 3→4: encrypted identity and OTP services align with session authentication.
Pre-flight: Tasks 3–4→5: identity, keys, categories, and sessions align with Google authentication.
Pre-flight: Tasks 3–4→6: encrypted identity, OTP storage, and non-PostgreSQL session align with reset grants.
Pre-flight: Tasks 2–3→7: payload encryption and seeded category schema align with category management.
Pre-flight: Tasks 2,7→8: blind indexes and general categories align with budgets and allocations.
Pre-flight: Tasks 2,7,8→9: month indexes, categories, and money align with expenses and merge.
Pre-flight: Tasks 8–9→10: budget and expense services align with report calculations.
Pre-flight: Tasks 2–10→11: crypto and API services cover rotation, contract, and security proof.

Task 1: complete — Laravel 13.40.0, Sanctum 4.3.3, and Socialite 5.31.0 installed; `/api/v1/health` RED at 404 then GREEN; full suite 3 tests/4 assertions; React 19.3.1, Vite 8.3.6, Tailwind 4.3.5, and shadcn 4.23.0 scaffold builds successfully.
Task 1: Ruling: Add a minimal `frontend/` React/Vite TypeScript scaffold with Tailwind and shadcn/ui dependencies — user explicitly expanded setup scope after approving the backend-first plan; no frontend features will be implemented yet — cost if wrong: extra scaffold files and dependencies exist before frontend work begins.
Task 1: Ruling: Remove shadcn's obsolete `baseUrl` alias setting while retaining `paths` — TypeScript 7.0.2 rejects `baseUrl`; the production frontend build proves alias resolution — cost if wrong: editor-only alias behavior could differ from the build.
Task 2: complete — seven focused security tests passed (18 assertions); full suite 10 tests/22 assertions; Pint passed. Per-user DEKs are wrapped by versioned KEKs; AES-256-GCM payloads bind record, owner, type, and schema; keyed blind indexes and no-plaintext identity/OTP schemas are in place.
Task 3: complete — registration and email verification focused tests 7/7 (65 assertions); full suite 17 tests/87 assertions; Pint passed. Registration accepts arbitrary RFC email domains, encrypts identity/password hash and OTP state, enforces 10-minute/five-attempt/60-second rules, restricts unverified sessions, and seeds six encrypted categories once.
Task 3: Ruling: Require Sanctum's stateful SPA boundary before creating a registration session — API-session middleware is only attached when Origin/Referer matches the allowlist; tests now model the React origin and missing-session requests fail before persistence — cost if wrong: non-browser API clients cannot register without a trusted Origin.
Task 4: complete — focused session/authorization tests 6/6 (61 assertions); full suite 23 tests/148 assertions; Pint passed. Login is generic on all credential failures, unverified credentials restore only a restricted session, `/me` is explicit, logout invalidates session/CSRF state, and stale encrypted `auth_version` is rejected.
Task 5: complete — Google auth tests 5/5 (39 assertions); full suite 28 tests/187 assertions; Pint passed. Verified new users, manual linking, pending-account replacement, OAuth state, and provider verification are covered; tokens/subject/email remain absent from plaintext SQL.
Task 5: Ruling: Bind the raw Google subject inside the encrypted identity as well as its blind lookup token — this detects a database writer moving a valid lookup token onto another user — cost if wrong: one additional encrypted identity field and comparison per Google login.
Task 6: complete — password reset tests 4/4 (75 assertions); full suite 32 tests/262 assertions; Pint and Composer validation passed. Generic forgot responses, arbitrary domains, manual-only eligibility, encrypted OTP limits, session-bound grants, replay rejection, password replacement, auth-version invalidation, and no auto-login are covered.
