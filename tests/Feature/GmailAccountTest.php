<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\GmailAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GmailAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_refresh_token_is_encrypted_at_rest(): void
    {
        $plain = '1//secret-refresh-token-value';

        $account = GmailAccount::factory()->create([
            'refresh_token' => $plain,
        ]);

        // The raw column value must NOT contain the plaintext token.
        $raw = DB::table('gmail_accounts')->where('id', $account->id)->value('refresh_token');
        $this->assertNotSame($plain, $raw);
        $this->assertStringNotContainsString($plain, (string) $raw);

        // But it must decrypt back to the original value.
        $this->assertSame($plain, Crypt::decryptString((string) $raw));

        // And the model exposes the decrypted value transparently.
        $this->assertSame($plain, $account->fresh()->refresh_token);
    }

    public function test_refresh_token_is_hidden_from_array_and_json(): void
    {
        $account = GmailAccount::factory()->create();

        $this->assertArrayNotHasKey('refresh_token', $account->toArray());
        $this->assertStringNotContainsString('refresh_token', $account->toJson());
    }

    public function test_status_is_cast_to_enum(): void
    {
        $account = GmailAccount::factory()->needsReauth()->create();

        $this->assertSame(AccountStatus::NeedsReauth, $account->status);
        $this->assertFalse($account->isConnected());
    }

    public function test_mark_needs_reauth_persists(): void
    {
        $account = GmailAccount::factory()->create();

        $account->markNeedsReauth();

        $this->assertSame(AccountStatus::NeedsReauth, $account->fresh()->status);
    }
}
