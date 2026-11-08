# Task 2 brief — Encryption Foundation and Security Schema

Build the per-user encryption foundation and the minimum schema that can store users, wrapped data keys, and OTP records without plaintext identity, password, or OTP columns.

Required proof:

- encrypted payloads round-trip with AES-256-GCM;
- authenticated context binds ciphertext to type, record UUID, and owner UUID;
- tampered or copied ciphertext fails closed;
- blind indexes are deterministic, scoped, and keyed;
- users, key, and OTP tables contain only opaque identifiers, ciphertext, keyed lookup tokens, version metadata, and relationships.

Run the focused security tests RED before implementation and GREEN afterward, then run the complete suite.
