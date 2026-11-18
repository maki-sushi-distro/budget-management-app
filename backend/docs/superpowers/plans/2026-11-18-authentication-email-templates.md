# Authentication Email Templates Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add secure responsive verification, password-reset, and email-confirmed messages to the existing Laravel mail flow.

**Architecture:** Existing Mailables continue using Laravel Mail and configured SMTP. Two OTP Mailables gain HTML views while retaining text views; a new confirmation Mailable is dispatched after the verification transaction commits. A shared Blade layout contains only inline CSS and local markup.

**Tech Stack:** PHP 8.3, Laravel 13 Mailables, Blade, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-18-authentication-email-templates-design.md`

## Global Constraints

- Do not alter OTP expiry, attempt, resend, single-use, encryption, or authorization behavior.
- Escape all dynamic content and include no remote resources or sensitive values beyond the intended OTP.
- Confirmation delivery failure must not undo a verified account.
- Do not add packages, SDK calls, migrations, or Mailtrap-specific application code.
- Do not stage or commit files.

## Review Focus

- HTML injection through dynamic values must be escaped.
- OTPs must not appear in subjects, headers, URLs, or logs.
- Mail delivery failure after verification must leave the account verified and return success.
- Confirmation must not be sent for invalid, expired, or exhausted OTPs.
- HTML and plain-text variants must carry the same security guidance and ten-minute expiry.

---

### Task 1: Render secure authentication emails

**Files:**
- Modify: `app/Mail/EmailVerificationOtpMail.php`
- Modify: `app/Mail/PasswordResetOtpMail.php`
- Create: `app/Mail/EmailConfirmedMail.php`
- Create: `resources/views/mail/layout.blade.php`
- Create: `resources/views/mail/email-verification-otp-html.blade.php`
- Modify: `resources/views/mail/email-verification-otp.blade.php`
- Create: `resources/views/mail/password-reset-otp-html.blade.php`
- Modify: `resources/views/mail/password-reset-otp.blade.php`
- Create: `resources/views/mail/email-confirmed-html.blade.php`
- Create: `resources/views/mail/email-confirmed.blade.php`
- Test: `tests/Feature/Mail/AuthenticationMailTest.php`

**Interfaces:**
- Consumes: `EmailVerificationOtpMail::__construct(string $otp)`, `PasswordResetOtpMail::__construct(string $otp)`.
- Produces: `EmailConfirmedMail`, HTML plus text variants for all three messages.

- [ ] Write rendering tests for fixed subjects, escaped content, OTP/expiry copy, plain-text parity, and absence of remote or sensitive content.
- [ ] Run `php artisan test tests/Feature/Mail/AuthenticationMailTest.php` and verify RED because HTML views and confirmation Mailable do not exist.
- [ ] Add the shared layout, message views, and minimal Mailable changes.
- [ ] Rerun the focused test and verify GREEN.

### Task 2: Send confirmation after successful verification

**Files:**
- Modify: `app/Services/Auth/EmailVerificationService.php`
- Modify: `tests/Feature/Auth/EmailVerificationTest.php`

**Interfaces:**
- Consumes: `EmailConfirmedMail`, verified decrypted identity email.
- Produces: one confirmation delivery attempt after a successful committed verification.

- [ ] Add failing tests proving valid OTP sends confirmation, invalid OTP does not, and confirmation transport failure does not reverse verification or fail the request.
- [ ] Run the focused verification tests and confirm RED.
- [ ] Send confirmation after the transaction, catching delivery failures without logging sensitive content.
- [ ] Rerun focused tests and verify GREEN.
- [ ] Run Pint and the complete non-PostgreSQL suite.
