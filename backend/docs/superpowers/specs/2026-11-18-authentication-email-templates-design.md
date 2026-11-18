# Authentication Email Templates Design

## Intent

Replace the current one-line authentication emails with responsive, accessible Budget Planner HTML emails while retaining plain-text fallbacks and the existing Laravel SMTP flow.

## Scope

- Verification OTP email with a prominent six-digit code and ten-minute expiry.
- Password-reset OTP email with the same security constraints.
- Email-confirmed message sent only after successful OTP verification.
- Shared Blade layout with inline, email-client-safe CSS and no remote content.

## Security constraints

- OTPs appear only in escaped message bodies, never subjects, URLs, logs, or database plaintext.
- No passwords, hashes, API keys, internal identifiers, tracking pixels, scripts, remote fonts, or third-party images.
- Subjects and sender metadata remain fixed application values.
- Existing expiry, attempt, cooldown, single-use, authorization, and encryption behavior is unchanged.
- Confirmation delivery happens after verification commits and a delivery failure does not reverse verified state.

## Approach

Use repository-owned Laravel Blade templates and the existing Mailables. This avoids Mailtrap-hosted template IDs and direct SDK calls; SMTP remains the only delivery boundary. A shared layout keeps visual changes consistent while each email retains its own HTML and plain-text content.
