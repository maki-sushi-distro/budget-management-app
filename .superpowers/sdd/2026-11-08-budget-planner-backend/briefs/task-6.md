# Task 6 brief — OTP-Gated Password Reset

Implement generic forgot-password responses for every email domain, encrypted and hashed reset OTP state, session-bound reset grants, and password replacement without automatic login.

Required proof:

- unknown, Google-only, rate-limited, and eligible accounts receive the same `202` response;
- only accounts with an encrypted manual password hash receive mail;
- OTP expiry, five-attempt limit, resend cooldown, single use, and replay rejection work;
- a verified OTP is required before reset and creates a 10-minute grant bound to session ID, user UUID, purpose, and encrypted `auth_version`;
- reset consumes the grant, replaces the encrypted hash, increments `auth_version`, invalidates all earlier sessions, rotates session/CSRF state, and leaves the user logged out.

Write failing tests first, implement minimally, then run the full suite and Pint.
