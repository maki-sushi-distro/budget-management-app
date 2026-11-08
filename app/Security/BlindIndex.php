<?php

namespace App\Security;

use InvalidArgumentException;

final readonly class BlindIndex
{
    public function __construct(private EncryptionKeyring $keyring) {}

    public function identity(string $scope, string $value): string
    {
        return $this->token($this->keyring->identityIndexKey(), $scope, $value);
    }

    public function forUser(string $dek, string $scope, string $value): string
    {
        if (strlen($dek) !== 32) {
            throw new InvalidArgumentException('The data encryption key must be exactly 32 bytes.');
        }

        $key = hash_hkdf('sha256', $dek, 32, 'budget-planner:blind-index:v1');

        return $this->token($key, $scope, $value);
    }

    private function token(string $key, string $scope, string $value): string
    {
        if ($scope === '') {
            throw new InvalidArgumentException('The blind-index scope cannot be empty.');
        }

        return hash_hmac('sha256', "budget-planner\0{$scope}\0{$value}", $key);
    }
}
