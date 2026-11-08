# Task 3 brief — Manual Registration and Email Verification

Implement manual registration with encrypted identity data, a restricted unverified session, encrypted/hashed six-digit email OTPs, resend controls, and one-time default category seeding after verification.

Required proof:

- valid registration returns `201` and stores no submitted name, email, password, or OTP in plaintext;
- duplicate registration is generic and safe;
- OTP expires after ten minutes, allows at most five failures, and resend is limited to sixty seconds;
- successful verification updates encrypted identity state, deletes the OTP, regenerates the session, and seeds six defaults exactly once;
- unverified users cannot use protected financial routes.

Write and run failing feature tests first, make the smallest implementation pass, then run the full suite and Pint.
