# Task 4 brief — Login, Logout, Current User, and Session Versioning

Implement generic manual login, restricted login for correct-but-unverified credentials, authenticated `/me`, secure logout, and encrypted `auth_version` session enforcement.

Required proof:

- unknown email, wrong password, Google-only identity, and identity-decryption failure share one generic login response;
- correct unverified credentials receive only a restricted verification session;
- verified credentials regenerate the session and can use `/me` without exposing ciphertext or hashes;
- logout invalidates the session and rotates CSRF state;
- stale `auth_version` sessions are rejected.

Write failing feature tests first, implement minimally, then run the complete suite and Pint.
