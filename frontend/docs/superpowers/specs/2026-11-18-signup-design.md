# Combined sign-up design

Implementation direction was subsequently confirmed through the user's supplied product brief and requests for both Figma and React changes. Latest instructions retain the current landing layout and branding, use distinct sidebar/page surfaces and nav icons, and reduce blank space. React account entry and landing refinements are implemented; Figma's latest refinements remain blocked by the Starter MCP quota. See `frontend/docs/design/README.md` for the exact delivery state.

## Intent and confirmed scope

Create a sign-up page for Budget Planner with a manual registration form and a Google sign-up button, using the authentication already integrated in Laravel. The user confirmed both methods on 2026-11-18. The preceding audit is `frontend/docs/audits/2026-11-18-signup-workflow-audit.md`.

## Approaches

1. **Recommended: reuse both Laravel flows.** Build React account screens, use cookie sessions and the existing Google redirect helper, and add local forwarding. This fits the current backend and avoids new auth libraries or token storage.
2. Add a separate frontend Google identity SDK. This would require a new exchange/verification contract and duplicate the integrated Socialite flow; it adds work without serving the request.

The implementation uses the first approach, consistent with the user's request to use the integrated Google OAuth and a manual form.

## Proposed screen and behavior

- `/signup`: retain the landing page's Budget Planner identity, Geist typography, cream/mint/teal palette, rounded surfaces, and responsive layout. Include a home link, clear heading, a full-width `Sign up with Google` button, a separator, and labeled name/email/password/password-confirmation inputs. Explain the 12–128 character password rule; support password visibility and appropriate autocomplete attributes.
- Submit manual registration only after successful CSRF initialization. Send exactly the backend's accepted fields. Show field errors for 422, retry guidance for network/5xx errors, a rate-limit message for 429, and a session-refresh message for 419. Disable repeat submissions while pending. Do not persist passwords in browser storage.
- After 201 `verification_required`, replace the form with an email verification step at `/verify-email`. Accept a six-digit OTP, retain leading zeros, support resend with a 60-second cooldown, and handle expired/invalid/exhausted codes. Call the existing authenticated verification/resend endpoints. Treat backend validation as authoritative.
- Google button navigates to `/auth/google/redirect` through the existing helper. Laravel completes provider verification and session creation, then returns to `/dashboard`. Do not add a frontend provider token or client secret.
- Bootstrap account state from `/api/v1/me` on account routes. Verified users reach `/dashboard`; unverified users reach verification; unauthenticated visitors see sign-up. An unavailable API displays a retry state rather than pretending the visitor is signed out.
- Provide a minimal `/dashboard` account-success screen showing the signed-in identity and working sign-out. This is a proposed builder choice to make the configured OAuth destination concrete, not a request to implement the full financial dashboard.
- Login, password recovery, privacy/terms documents, budget/expense/report screens, and a new Google SDK remain outside this feature. Avoid adding new links that imply those screens work.

## Integration and limits

- Add Vite proxy entries for `/api`, `/sanctum` and `/auth/google`, preserving the Vercel deployment rewrites. Default local backend target: `http://127.0.0.1:8000`, with documented configuration.
- Document local frontend/backend hosts, Sanctum stateful domains and Google callback URI requirements without editing credentials or deployment state.
- Prefer frontend changes. Any backend changes should be narrowly limited to browser-friendly OAuth error recovery and meaningful callback-session regression coverage if required; preserve existing service/account-linking semantics.
- Existing dirty files must remain untouched. Do not commit, stage, push or deploy as part of this proposal.

## Acceptance

Manual registration → OTP → verified account; Google navigation → existing provider callback → verified account; duplicate email/invalid input/rate limits/network errors; OTP resend/expiry; restored sessions and logout; direct-route refresh; mobile layout and keyboard access. Run focused behavior tests, existing frontend checks and affected backend auth tests. A real Google round trip and actual mail delivery remain explicitly unverified unless the necessary running configuration is available.
