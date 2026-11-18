# Sign-up reliability fixes

User authorization: audit and fix sign-up errors, preserving unrelated working changes and the existing layout. No production deployment, account submission, credential changes or encryption-key rotation.

Confirmed source defects: raw HTML-browser Google callback failures; untransactional OTP replacement on failed resend delivery; unguarded browser storage after successful registration/verification; stale form errors; generic API parsing conflating malformed proxy responses with backend failures. The original production exception remains unknown: the attached deployment log contains only successful startup and an expected unauthenticated `/me` request.

1. Add failing frontend regressions for unavailable browser storage, missing CSRF cookies, HTML CSRF/proxy responses, safe error codes and Unicode passwords.
2. Add failing backend regressions for SMTP delivery failure with transaction rollback, preserving an existing OTP on failed resend, repeat verification, and browser OAuth failure recovery/session success.
3. Apply narrow fixes at the client transport/verification helpers and backend auth controllers/services. Preserve JSON callback contracts and all security checks. Do not retry registration automatically.
4. Keep forms usable and errors current: native/React validation agree with server limits, pending submission uses a synchronous guard, field edits clear stale feedback, session-loss recovery is explicit.
5. Run focused tests, full default backend/frontend suites, frontend lint/build and formatting checks on changed PHP only. Request focused review. Document remaining production/configuration and browser limits.

Follow-up scope: use PostgreSQL only, including isolated regression and browser databases. Guard test startup against resetting the application database. Diagnose missing production data-encryption configuration and return a safe typed service-unavailable response. Prepare initial keys locally without changing the production service. Production key transmission/restart requires explicit approval. Preserve OAuth state validation; the cause of the reported production state loss remains unconfirmed.

The user subsequently authorized fixes for the audit findings. Normalize only string signup identity fields, handle Google unique-constraint conflicts with a safe validation error, align the full-name Unicode limit, and verify real Socialite state consumption/replay rejection. Render inspection confirmed ephemeral file sessions. Preserve the existing security requirement for a separate Redis session store; enable the standard PhpRedis extension in the image. Production secret transmission, new infrastructure and deployment remain separate from local implementation.
