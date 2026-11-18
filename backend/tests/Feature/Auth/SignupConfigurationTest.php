<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SignupConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_identity_key_fails_safely_before_creating_an_account(): void
    {
        config(['data-security.identity_index_key' => null]);
        $this->assertUnavailable();
    }

    public function test_missing_wrapping_key_rolls_back_the_new_account(): void
    {
        config(['data-security.keks.v1' => null]);
        $this->assertUnavailable();
    }

    public function test_invalid_wrapping_key_is_not_disclosed_in_the_error_response(): void
    {
        config(['data-security.keks.v1' => 'private-invalid-value']);
        $this->assertUnavailable();
    }

    private function assertUnavailable(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'QA Student', 'email' => 'config@example.test',
            'password' => 'A long QA passphrase!', 'password_confirmation' => 'A long QA passphrase!',
        ])->assertStatus(503)->assertExactJson(['code' => 'account_configuration_unavailable'])
            ->assertDontSee('private-invalid-value');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_data_keys', 0);
        Mail::assertNothingSent();
    }
}
