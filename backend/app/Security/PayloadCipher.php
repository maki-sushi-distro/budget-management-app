<?php

namespace App\Security;

use Illuminate\Encryption\Encrypter;
use InvalidArgumentException;
use JsonException;
use UnexpectedValueException;

final class PayloadCipher
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function encrypt(
        string $dek,
        string $type,
        string $recordId,
        string $userId,
        array $fields,
        int $version = 1,
    ): string {
        $payload = [
            'record_id' => $recordId,
            'user_id' => $userId,
            'record_type' => $type,
            'schema_version' => $version,
            'fields' => $fields,
        ];

        return $this->encrypter($dek)->encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    public function decrypt(
        string $dek,
        string $type,
        string $recordId,
        string $userId,
        string $ciphertext,
        int $version,
    ): array {
        $payload = json_decode(
            $this->encrypter($dek)->decryptString($ciphertext),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        if (! is_array($payload)
            || ($payload['record_id'] ?? null) !== $recordId
            || ($payload['user_id'] ?? null) !== $userId
            || ($payload['record_type'] ?? null) !== $type
            || ($payload['schema_version'] ?? null) !== $version
            || ! is_array($payload['fields'] ?? null)) {
            throw new UnexpectedValueException('Encrypted payload context mismatch.');
        }

        return $payload['fields'];
    }

    private function encrypter(string $key): Encrypter
    {
        if (strlen($key) !== 32) {
            throw new InvalidArgumentException('The data encryption key must be exactly 32 bytes.');
        }

        return new Encrypter($key, 'aes-256-gcm');
    }
}
