<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertNotNull($response->headers->get('Permissions-Policy'));
    }

    public function test_refresh_token_never_appears_in_dashboard_html(): void
    {
        $secret = '1//super-secret-refresh-token-value';
        GmailAccount::factory()->create(['refresh_token' => $secret, 'email' => 'x@example.com']);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee($secret);
    }

    public function test_refresh_token_is_not_exposed_when_model_serialized(): void
    {
        $account = GmailAccount::factory()->create(['refresh_token' => '1//leak-me']);

        $this->assertStringNotContainsString('1//leak-me', json_encode($account->toArray()));
        $this->assertStringNotContainsString('refresh_token', $account->toJson());
    }

    public function test_guest_cannot_reach_protected_pages(): void
    {
        $account = GmailAccount::factory()->create();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get(route('accounts.mail.index', $account))->assertRedirect('/login');
        $this->get('/oauth/google/redirect')->assertRedirect('/login');
        $this->delete(route('accounts.disconnect', $account))->assertRedirect('/login');
    }
}
