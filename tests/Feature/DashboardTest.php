<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_connected_accounts(): void
    {
        $connected = GmailAccount::factory()->create(['email' => 'one@example.com']);
        $reauth = GmailAccount::factory()->needsReauth()->create(['email' => 'two@example.com']);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $response->assertSee('one@example.com');
        $response->assertSee('two@example.com');
        $response->assertSee('Needs re-auth');
        $response->assertSee('Connect Gmail account');
    }

    public function test_dashboard_shows_empty_state_with_no_accounts(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $response->assertSee('No accounts connected yet');
    }

    public function test_disconnected_accounts_are_not_listed(): void
    {
        $account = GmailAccount::factory()->create(['email' => 'gone@example.com']);
        $account->delete();

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('gone@example.com');
    }
}
