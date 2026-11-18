<?php

namespace Tests\Feature\Categories;

use App\Mail\EmailVerificationOtpMail;
use App\Models\Category;
use App\Models\User;
use App\Security\BlindIndex;
use App\Security\UserKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_name_and_type_are_ciphertext_with_blind_uniqueness(): void
    {
        $user = $this->verifiedUser('categories@example.com');

        $response = $this->postJson('/api/v1/categories', [
            'name' => '  Health  ',
            'type' => 'general',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Health')
            ->assertJsonPath('data.type', 'general');

        $category = Category::query()->findOrFail($response->json('data.id'));
        $raw = json_encode((array) DB::table('categories')->where('id', $category->id)->first(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Health', $raw);
        $this->assertStringNotContainsString('general', $raw);
        $this->assertSame(
            app(BlindIndex::class)->forUser(app(UserKeyService::class)->unwrap($user), 'category-name', 'health'),
            $category->name_lookup,
        );

        $this->postJson('/api/v1/categories', ['name' => 'health', 'type' => 'meal'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'category_name_taken');

        $this->patchJson('/api/v1/categories/'.$category->id, [
            'name' => 'Dining',
            'type' => 'meal',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Dining')
            ->assertJsonPath('data.type', 'meal')
            ->assertJsonMissingPath('data.encrypted_payload');

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(7, 'data');
    }

    public function test_create_rejects_trimmed_empty_over_80_invalid_type_and_unknown_fields(): void
    {
        $this->verifiedUser('category-validation@example.com');

        $this->postJson('/api/v1/categories', [
            'name' => '   ',
            'type' => 'invalid',
            'user_id' => 'attacker-controlled',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'type', 'request']);

        $this->postJson('/api/v1/categories', [
            'name' => str_repeat('a', 81),
            'type' => 'general',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_foreign_category_returns_404_before_foreign_key_unwrap(): void
    {
        $owner = $this->verifiedUser('category-owner@example.com');
        $foreignCategory = $owner->categories()->firstOrFail();
        $owner->dataKey()->update(['wrapped_dek' => 'tampered']);

        $this->verifiedUser('category-attacker@example.com');

        $this->getJson('/api/v1/categories')->assertOk();

        $this->patchJson('/api/v1/categories/'.$foreignCategory->id, [
            'name' => 'Stolen',
        ])->assertNotFound();
    }

    private function verifiedUser(string $email): User
    {
        Mail::fake();
        $this->postJson('/api/v1/register', [
            'name' => 'Category User',
            'email' => $email,
            'password' => 'Long secure passphrase!',
            'password_confirmation' => 'Long secure passphrase!',
        ])->assertCreated();
        $otp = null;
        Mail::assertSent(EmailVerificationOtpMail::class, function (EmailVerificationOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        $this->postJson('/api/v1/email/verify-otp', ['otp' => $otp])->assertOk();

        return User::query()
            ->where('email_lookup', app(BlindIndex::class)->identity('email', mb_strtolower($email)))
            ->sole();
    }
}
