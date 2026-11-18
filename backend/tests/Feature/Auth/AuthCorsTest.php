<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class AuthCorsTest extends TestCase
{
    public function test_configured_frontend_can_preflight_cookie_authenticated_registration(): void
    {
        $origin = 'http://localhost:5173';
        $this->options('/api/v1/register', [], [
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type,x-xsrf-token',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_csrf_cookie_preflight_supports_the_same_trusted_frontend(): void
    {
        $origin = 'http://localhost:5173';
        $this->options('/sanctum/csrf-cookie', [], [
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'GET',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_untrusted_origin_is_not_allowed_to_read_auth_responses(): void
    {
        $this->options('/api/v1/register', [], [
            'Origin' => 'https://untrusted.example',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type,x-xsrf-token',
        ])->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
