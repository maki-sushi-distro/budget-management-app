<?php

namespace App\Security;

use App\Models\User;
use App\Models\UserDataKey;
use Illuminate\Encryption\Encrypter;
use UnexpectedValueException;

final readonly class UserKeyService
{
    public function __construct(private EncryptionKeyring $keyring) {}

    public function create(User $user): string
    {
        $dek = random_bytes(32);
        $version = $this->keyring->currentVersion();

        UserDataKey::query()->create([
            'user_id' => $user->getKey(),
            'wrapped_dek' => $this->wrap($dek, $version),
            'kek_version' => $version,
        ]);

        $user->unsetRelation('dataKey');

        return $dek;
    }

    public function unwrap(User $user): string
    {
        $dataKey = $user->dataKey()->firstOrFail();
        $encoded = (new Encrypter(
            $this->keyring->kek($dataKey->kek_version),
            'aes-256-gcm',
        ))->decryptString($dataKey->wrapped_dek);
        $dek = base64_decode($encoded, true);

        if ($dek === false || strlen($dek) !== 32) {
            throw new UnexpectedValueException('The wrapped data encryption key is invalid.');
        }

        return $dek;
    }

    public function rewrap(User $user, string $targetVersion): void
    {
        $dek = $this->unwrap($user);

        $user->dataKey()->update([
            'wrapped_dek' => $this->wrap($dek, $targetVersion),
            'kek_version' => $targetVersion,
        ]);
        $user->unsetRelation('dataKey');
    }

    public function replace(User $user, string $dek, string $kekVersion): void
    {
        $this->keyring->kek($kekVersion);
        $user->dataKey()->update([
            'wrapped_dek' => $this->wrap($dek, $kekVersion),
            'kek_version' => $kekVersion,
        ]);
        $user->unsetRelation('dataKey');
    }

    private function wrap(string $dek, string $version): string
    {
        return (new Encrypter(
            $this->keyring->kek($version),
            'aes-256-gcm',
        ))->encryptString(base64_encode($dek));
    }
}
