# Task 5 brief — Google Signup, Login, and Safe Linking

Implement Google OAuth through Laravel Socialite with verified-provider-email enforcement and state protection.

Required proof:

- a new verified Google identity creates a verified Google-only user with a fresh DEK and six categories;
- a verified email links a Google subject blind token to an existing verified manual account without removing its password;
- a matching unverified manual registration is deleted with its OTP/DEK and replaced by a fresh verified Google-only account;
- unverified provider email and invalid OAuth state are rejected;
- provider tokens and Google subject are never stored in plaintext.

Write failing tests first, implement the minimal callback and service, then run the full suite and Pint.
