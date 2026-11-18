# Encryption key recovery runbook

## Scope

This procedure recovers access after an application KEK configuration loss. KEKs and the identity blind-index key must live outside PostgreSQL. A database backup alone cannot decrypt identities or financial payloads.

## Recovery

1. Isolate a recovery host with no public ingress and copy a database snapshot into an isolated PostgreSQL instance.
2. Restore the exact retained `DATA_SECURITY_KEK_<version>` values referenced by `user_data_keys.kek_version`, plus `DATA_SECURITY_IDENTITY_INDEX_KEY`. Never paste keys into tickets, logs, shell history, or this repository.
3. Set `DATA_SECURITY_CURRENT_KEK_VERSION` to an existing retained version and clear Laravel configuration cache.
4. Run `php artisan data:verify-encrypted-storage`. It prints counts/status only and must exit successfully.
5. Verify one synthetic recovery account through the API. Do not print decrypted fields.
6. If moving to a new KEK, configure it under the next version, run `php artisan data:rewrap-user-keys --to=vN`, set it current, clear configuration cache, and rerun verification.
7. Destroy the isolated database, environment file, process history, and recovery-host secrets according to the organization’s media policy.

## DEK rotation

Use `php artisan data:rotate-user-key <user-uuid>`. It locks the user and atomically re-encrypts identity, OTP, category, budget, allocation, and expense payloads, then replaces per-user blind indexes and the wrapped DEK. A failure rolls back the transaction.

## Limits

Authenticated encryption detects modified or moved ciphertext, and external keys protect a stolen database snapshot. It does not prevent deletion, traffic analysis from visible UUID relationships, or an attacker with both the database and live application keys. Full valid-snapshot rollback detection and recovery from deliberate row deletion are outside the MVP guarantee; retain protected backups and audit infrastructure.
