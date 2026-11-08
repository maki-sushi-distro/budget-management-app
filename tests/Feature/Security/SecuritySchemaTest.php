<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Security\EncryptionKeyring;
use App\Security\UserKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecuritySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_tables_contain_no_plain_email_password_or_otp_columns(): void
    {
        $this->assertSame([
            'id',
            'identity_payload',
            'email_lookup',
            'google_subject_lookup',
            'payload_version',
        ], Schema::getColumnListing('users'));

        $this->assertSame([
            'user_id',
            'wrapped_dek',
            'kek_version',
            'created_at',
            'updated_at',
        ], Schema::getColumnListing('user_data_keys'));

        foreach (['email_verification_otps', 'password_reset_otps'] as $table) {
            $this->assertSame([
                'user_id',
                'encrypted_payload',
                'payload_version',
            ], Schema::getColumnListing($table));
        }
    }

    public function test_user_dek_is_wrapped_and_can_be_rewrapped_without_changing_plaintext(): void
    {
        $user = User::query()->create([
            'identity_payload' => 'encrypted-identity',
            'email_lookup' => str_repeat('a', 64),
            'payload_version' => 1,
        ]);
        $service = new UserKeyService(new EncryptionKeyring);

        $dek = $service->create($user);

        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame(32, strlen($dek));
        $this->assertSame($dek, $service->unwrap($user));
        $this->assertStringNotContainsString(base64_encode($dek), $user->dataKey->wrapped_dek);

        config()->set('data-security.keks.v2', 'base64:'.base64_encode(str_repeat("\x55", 32)));
        $service->rewrap($user, 'v2');

        $this->assertSame('v2', $user->dataKey->fresh()->kek_version);
        $this->assertSame($dek, $service->unwrap($user));
    }
}
