<?php

namespace Tests\Feature\Auth;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class GoogleOAuthStateTest extends TestCase
{
    public function test_real_socialite_state_survives_redirect_and_can_only_be_consumed_once(): void
    {
        config(['services.google.client_id' => 'qa-client', 'services.google.client_secret' => 'qa-secret',
            'services.google.redirect' => 'https://planner.example/auth/google/callback']);
        $response = $this->get('/auth/google/redirect')->assertRedirect()
            ->assertHeader('Cache-Control', 'no-store, private');
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $parameters);
        $this->assertNotEmpty($parameters['state']);
        $this->assertSame($parameters['state'], session('state'));
        $this->assertSame('https://planner.example/auth/google/callback', $parameters['redirect_uri']);

        // Only the HTTP exchange is faked; Socialite's state check remains real.
        $exchange = new MockHandler([new ConnectException('QA connection failure', new Request('POST', 'https://oauth2.googleapis.com/token'))]);
        $provider = Socialite::driver('google');
        $provider->setHttpClient(new Client(['handler' => HandlerStack::create($exchange)]));
        $this->app->refresh('request', $provider, 'setRequest');
        $callback = '/auth/google/callback?'.http_build_query(['state' => $parameters['state'], 'code' => 'qa-only-code']);

        $this->getJson($callback)->assertStatus(503)->assertExactJson(['code' => 'google_provider_unavailable']);
        $this->assertSame(0, $exchange->count());
        $this->assertNull(session('state'));
        $this->getJson($callback)->assertBadRequest()->assertExactJson(['code' => 'oauth_state_invalid']);
        $this->assertGuest();
    }
}
