<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'admin@mailhub.test',
            'password' => Hash::make('secret-password'),
        ]);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_log_in_and_reach_dashboard(): void
    {
        $admin = $this->admin();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret-password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_is_recorded_in_the_audit_log(): void
    {
        $admin = $this->admin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret-password',
        ]);

        $this->assertDatabaseHas('actions', [
            'user_id' => $admin->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_logout_is_recorded_in_the_audit_log(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/logout');

        $this->assertDatabaseHas('actions', [
            'user_id' => $admin->id,
            'action' => 'auth.logout',
        ]);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $this->assertDatabaseMissing('actions', ['action' => 'auth.login']);
    }
}
