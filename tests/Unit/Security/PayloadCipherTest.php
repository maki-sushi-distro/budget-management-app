<?php

namespace Tests\Unit\Security;

use App\Security\BlindIndex;
use App\Security\EncryptionKeyring;
use App\Security\PayloadCipher;
use Illuminate\Contracts\Encryption\DecryptException;
use Tests\TestCase;
use UnexpectedValueException;

class PayloadCipherTest extends TestCase
{
    private string $dek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dek = str_repeat("\x33", 32);
    }

    public function test_payload_round_trips_and_binds_record_context(): void
    {
        $cipher = new PayloadCipher;
        $fields = ['amount_centavos' => 12345, 'description' => 'Private lunch'];

        $encrypted = $cipher->encrypt(
            $this->dek,
            'expense',
            '6c98653c-c24f-41d1-820c-aad436484379',
            '42590d64-f551-4daa-bbe2-55e169d0dc52',
            $fields,
        );

        $this->assertSame(
            $fields,
            $cipher->decrypt(
                $this->dek,
                'expense',
                '6c98653c-c24f-41d1-820c-aad436484379',
                '42590d64-f551-4daa-bbe2-55e169d0dc52',
                $encrypted,
                1,
            ),
        );
        $this->assertStringNotContainsString('Private lunch', $encrypted);
    }

    public function test_tampered_ciphertext_throws_without_plaintext(): void
    {
        $cipher = new PayloadCipher;
        $encrypted = $cipher->encrypt($this->dek, 'expense', 'record-a', 'user-a', ['secret' => 'hidden']);
        $tampered = substr($encrypted, 0, -1).($encrypted[-1] === 'A' ? 'B' : 'A');

        $this->expectException(DecryptException::class);
        $cipher->decrypt($this->dek, 'expense', 'record-a', 'user-a', $tampered, 1);
    }

    public function test_ciphertext_copied_to_another_record_is_rejected(): void
    {
        $cipher = new PayloadCipher;
        $encrypted = $cipher->encrypt($this->dek, 'expense', 'record-a', 'user-a', ['secret' => 'hidden']);

        $this->expectException(UnexpectedValueException::class);
        $cipher->decrypt($this->dek, 'expense', 'record-b', 'user-a', $encrypted, 1);
    }

    public function test_blind_indexes_are_deterministic_keyed_and_scope_separated(): void
    {
        $blindIndex = new BlindIndex(new EncryptionKeyring);

        $this->assertSame(
            $blindIndex->identity('email', 'person@example.com'),
            $blindIndex->identity('email', 'person@example.com'),
        );
        $this->assertNotSame(
            $blindIndex->identity('email', 'person@example.com'),
            $blindIndex->identity('google-subject', 'person@example.com'),
        );
        $this->assertNotSame(
            $blindIndex->forUser($this->dek, 'month', '2026-11'),
            $blindIndex->forUser(str_repeat("\x44", 32), 'month', '2026-11'),
        );
    }

    public function test_keyring_rejects_malformed_keys(): void
    {
        config()->set('data-security.keks.broken', 'base64:not-valid-base64');

        $this->expectException(UnexpectedValueException::class);
        (new EncryptionKeyring)->kek('broken');
    }
}
