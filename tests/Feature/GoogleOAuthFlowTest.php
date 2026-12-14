<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\GmailAccount;
use App\Models\User;
use App\Services\Google\GoogleOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class GoogleOAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_connect_routes_require_authentication(): void
    {
        $this->get('/oauth/google/redirect')->assertRedirect('/login');
        $this->get('/oauth/google/callback')->assertRedirect('/login');
    }

    public function test_redirect_sends_user_to_google_and_stores_state(): void
    {
        config()->set('google.client_id', 'test-client-id.apps.googleusercontent.com');

        $response = $this->actingAs($this->admin())->get('/oauth/google/redirect');

        $response->assertRedirectContains('accounts.google.com');
        $this->assertNotEmpty(session('google_oauth_state'));
    }

    public function test_callback_connects_account_and_stores_encrypted_token(): void
    {
        $this->mock(GoogleOAuthService::class, function (MockInterface $m): void {
            $m->shouldReceive('exchangeCode')->once()->andReturn([
                'access_token' => 'ya29.access',
                'refresh_token' => '1//the-refresh-token',
                'scope' => 'https://www.googleapis.com/auth/gmail.readonly https://www.googleapis.com/auth/gmail.send',
                'expires_in' => 3600,
            ]);
            $m->shouldReceive('userInfo')->once()->andReturn([
                'email' => 'owner@example.com',
                'google_user_id' => '123456789',
                'avatar_url' => 'https://example.com/pic.jpg',
            ]);
        });

        $response = $this->actingAs($this->admin())
            ->withSession(['google_oauth_state' => 'state-abc'])
            ->get('/oauth/google/callback?state=state-abc&code=auth-code');

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $account = GmailAccount::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame(AccountStatus::Connected, $account->status);
        $this->assertSame('1//the-refresh-token', $account->refresh_token);

        // Stored encrypted, not in plaintext.
        $raw = DB::table('gmail_accounts')->where('id', $account->id)->value('refresh_token');
        $this->assertNotSame('1//the-refresh-token', $raw);
        $this->assertSame('1//the-refresh-token', Crypt::decryptString((string) $raw));

        $this->assertDatabaseHas('actions', [
            'account_id' => $account->id,
            'action' => 'account.connected',
        ]);
    }

    public function test_callback_rejects_invalid_state(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['google_oauth_state' => 'real-state'])
            ->get('/oauth/google/callback?state=forged-state&code=auth-code');

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('gmail_accounts', 0);
    }

    public function test_callback_handles_user_denial(): void
    {
        $response = $this->actingAs($this->admin())
            ->withSession(['google_oauth_state' => 'real-state'])
            ->get('/oauth/google/callback?error=access_denied');

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('gmail_accounts', 0);
    }

    public function test_callback_requires_a_refresh_token(): void
    {
        $this->mock(GoogleOAuthService::class, function (MockInterface $m): void {
            $m->shouldReceive('exchangeCode')->once()->andReturn([
                'access_token' => 'ya29.access',
                'expires_in' => 3600,
                // no refresh_token
            ]);
        });

        $response = $this->actingAs($this->admin())
            ->withSession(['google_oauth_state' => 'state-abc'])
            ->get('/oauth/google/callback?state=state-abc&code=auth-code');

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('gmail_accounts', 0);
    }

    public function test_reconnecting_restores_a_disconnected_account(): void
    {
        $existing = GmailAccount::factory()->create(['email' => 'owner@example.com']);
        $existing->delete(); // soft-deleted / disconnected

        $this->mock(GoogleOAuthService::class, function (MockInterface $m): void {
            $m->shouldReceive('exchangeCode')->once()->andReturn([
                'access_token' => 'ya29.access',
                'refresh_token' => '1//new-refresh-token',
                'scope' => 'https://www.googleapis.com/auth/gmail.readonly',
                'expires_in' => 3600,
            ]);
            $m->shouldReceive('userInfo')->once()->andReturn([
                'email' => 'owner@example.com',
                'google_user_id' => '123456789',
                'avatar_url' => null,
            ]);
        });

        $this->actingAs($this->admin())
            ->withSession(['google_oauth_state' => 'state-abc'])
            ->get('/oauth/google/callback?state=state-abc&code=auth-code');

        $account = GmailAccount::where('email', 'owner@example.com')->firstOrFail();
        $this->assertNull($account->deleted_at);
        $this->assertSame(AccountStatus::Connected, $account->status);
        $this->assertSame('1//new-refresh-token', $account->refresh_token);
        $this->assertDatabaseCount('gmail_accounts', 1);
    }

    public function test_disconnect_revokes_and_soft_deletes(): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response('', 200),
        ]);

        $account = GmailAccount::factory()->create();

        $response = $this->actingAs($this->admin())
            ->delete(route('accounts.disconnect', $account));

        $response->assertRedirect(route('dashboard'));
        $this->assertSoftDeleted('gmail_accounts', ['id' => $account->id]);
        $this->assertDatabaseHas('actions', [
            'account_id' => $account->id,
            'action' => 'account.disconnected',
        ]);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'oauth2.googleapis.com'));
    }
}
