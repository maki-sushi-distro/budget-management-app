<?php

namespace App\Security;

use App\Exceptions\SecurityConfigurationUnavailable;

final class EncryptionKeyring
{
    public function currentVersion(): string
    {
        $version = config('data-security.current_kek_version');

        if (! is_string($version) || $version === '') {
            throw new SecurityConfigurationUnavailable('The current encryption key version is not configured.');
        }

        return $version;
    }

    public function kek(string $version): string
    {
        return $this->decode(config("data-security.keks.{$version}"), 'encryption key');
    }

    public function identityIndexKey(): string
    {
        return $this->decode(config('data-security.identity_index_key'), 'identity index key');
    }

    private function decode(mixed $encoded, string $label): string
    {
        if (! is_string($encoded) || ! str_starts_with($encoded, 'base64:')) {
            throw new SecurityConfigurationUnavailable("The {$label} must be a base64-encoded 32-byte key.");
        }

        $key = base64_decode(substr($encoded, 7), true);

        if ($key === false || strlen($key) !== 32) {
            throw new SecurityConfigurationUnavailable("The {$label} must be a base64-encoded 32-byte key.");
        }

        return $key;
    }
}
