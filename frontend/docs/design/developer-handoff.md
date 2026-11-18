# Developer handoff

## Tokens and components

| Semantic role | React token / CSS | Light value |
| --- | --- | --- |
| Page | `--page-cream` | `#F5F4ED` |
| Content surface | `--page-paper` | `#FBFAF5` |
| Sidebar / text | `--account-sidebar`, `--page-ink` | `#122B2A` |
| Muted surface | `--page-mint` | `#DBECE7` |
| Primary action | `--page-teal-dark` | `#17675F` |
| Secondary text | `--page-muted` | `#52645F` |
| Boundary | `--page-line` | `#869B92` |

Figma's initial variables use shadcn-aligned names: `background`, `surface`, `foreground`, `muted`, `muted-foreground`, `primary`, `primary-foreground`, `border`, `success`, `warning`, `destructive`, and corresponding status surfaces. Its original neutral palette has not yet been reconciled with the latest landing-aligned palette. Map semantic names to the CSS variables above during the Figma update. Starter exposes paired single-mode collections for Light/Dark instead of a multi-mode collection.

Figma component names: Button (primary/secondary/ghost/destructive and default/hover/focus/disabled/loading), Input (default/focus/error/disabled), CurrencyInput, CategoryChip, ExpenseRow, SummaryStat, StatusBadge, Progress, Toast, EmptyState, ChartContainer, SidebarItem, BottomNav, Tabs, CalendarDay and TableRow. Use shadcn/ui Button/Input/Select/Tabs/Dialog/Sheet/Toast/Progress/Calendar/Table roles when implementing later product views. Full Dialog/Sheet/Select families remain to be finished in Figma.

Use Geist, already installed in React; Figma may need Inter fallback if Geist is unavailable. Six type sizes cover normal application views: 12, 14, 16, 24 and 40px, with 14px medium labels. Keep the landing display hierarchy responsive. Base spacing follows 4/8px increments, with 8px controls and 12px containers. Money uses `font-variant-numeric: tabular-nums lining-nums`, two decimals and right alignment. Use minus signs plus explanatory text for negative amounts.

## Implemented account contract

- API prefix `/api/v1`; cookie credentials included. Do not store auth or provider tokens in browser storage.
- Before a state-changing auth request, GET `/sanctum/csrf-cookie`, then send the decoded `XSRF-TOKEN` as `X-XSRF-TOKEN`.
- Register POST: `name`, `email`, `password`, `password_confirmation`; 201 `verification_required`.
- Login POST: `email`, `password`; 200 `authenticated` or `verification_required`.
- Me GET: `{data:{id,name,email,email_verified}}`. Only 401 means signed out. An unavailable/invalid response displays retry guidance.
- Verify OTP POST: `{otp:"004821"}`; 200 `verified`. Keep OTP as a string.
- Resend POST: 200 `otp_sent`; 60-second server cooldown. Browser timestamp contains no token or identity and only informs the countdown.
- Logout POST: 200 `logged_out`.
- Google: navigate to `/auth/google/redirect`; Laravel owns state, provider checks, linking and session establishment; callback success returns to `/dashboard`.
- 422 field errors are rendered next to fields. 401, 419, 429, network and 5xx failures have distinct recovery guidance. Client validation supplements server validation.

`frontend/vite.config.ts` forwards API/Sanctum/Google paths to `http://127.0.0.1:8000` and preserves the frontend Host and Origin. Use the actual Vite URL/port in Sanctum configuration. The Google callback URI and FRONTEND_URL must preserve the same browser hostname; cookies cannot transfer between `localhost` and `127.0.0.1`. Vite tries the next port when the default is occupied, so check its console output. Existing Vercel routing was preserved. No secrets or deployment settings were changed.

Google cancellation/provider errors currently remain backend-owned recovery gaps noted in the audit. The frontend can show an `oauth_error` notice if the backend redirects with that parameter; this change did not add that backend redirect.

The read-only final review also found current local configuration blockers: `backend/.env` points FRONTEND_URL at a Vercel management/project page rather than the frontend app, and has no explicit SANCTUM_STATEFUL_DOMAINS entry for Vite. Correct those non-secret URL/host settings for the intended environment before live acceptance. This task preserved the existing environment file.

## Broader financial UI contract

Use server-calculated totals in actual financial screens. The sample month is June 2026: allowance ₱10,000.00, meal limit ₱150.00, 22 eligible days, planned meals ₱3,300.00, allocations ₱1,800.00, planning balance ₱4,900.00, recorded expenses ₱1,950.00, actual balance ₱8,050.00. Category totals ₱1,050.00 meals + ₱450.00 transportation + ₱300.00 school + ₱150.00 other = ₱1,950.00.

For Recharts, use a category `BarChart` and weekly/monthly `LineChart`, with labeled axes, explicit peso values, tooltip equivalents and adjacent readable tables. Sample week spending 420 + 560 + 970 + 0 + 0 = 1,950. Week boundaries are Sunday–Saturday. Status thresholds: below 80% On track; 80–100% Near limit; above 100% Over budget. Combine semantic color, Lucide icon and text.

At 390px, use a single content column and reachable primary action; at 768px, keep a single wider column where two columns would crowd data; at 1440px, show the distinct sidebar and a bounded two-column content area. Preserve 44px targets, visible focus and 200% text zoom. Safe-area insets belong to later persistent mobile tabs/PWA work.

New React product scope is account entry plus the landing refinement. Financial CRUD, full dashboard, onboarding, reports, preferences, Google disconnect, forgot/reset screens, undo persistence, offline writes and PWA installation are not implemented by this change. Design concepts for them need backend contract and runtime validation before implementation.

## Verification

- Backend baseline in this session: 69 passed / 570 assertions; no backend code modified.
- Frontend latest run: 7 passed; production build passed; lint completed with one pre-existing Fast Refresh warning in `components/ui/button.tsx`.
- Browser observations using the loopback synthetic fixture: desktop landing retained its original three-column grid; manual registration reached verification; mismatch and invalid OTP feedback appeared; leading-zero OTP reached account success. Local browser session resets interrupted remaining repeated responsive/logout checks, so those are not claimed as complete.
- The fixture uses memory only and does not verify Laravel, mail delivery, Google, production cookies or CSRF enforcement. Real provider/email/PostgreSQL/deployment checks remain unexecuted.
- Completion plugin: JavaScript syntax checked only. Native Figma execution, dark rendering, prototype navigation and final visual acceptance remain unverified.
- Focused independent source review: no confirmed blocking frontend regressions. Mobile account navigation was made wrapping to prevent narrow-layout crowding.
