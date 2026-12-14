<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Exceptions\TokenRefreshException;
use App\Jobs\SyncGmailAccount;
use App\Models\GmailAccount;
use App\Services\Google\GmailService;
use App\Services\Google\GoogleTokenManager;
use App\Services\Google\MailboxService;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery\MockInterface;
use Tests\TestCase;

class SyncGmailAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_updates_profile_and_unread_count(): void
    {
        $account = GmailAccount::factory()->create([
            'avatar_url' => null,
            'unread_count' => null,
            'last_synced_at' => null,
        ]);

        $gmail = $this->mock(GmailService::class, function (MockInterface $m): void {
            $m->shouldReceive('profileFor')->once()->andReturn([
                'email' => 'owner@example.com',
                'google_user_id' => '999',
                'avatar_url' => 'https://example.com/a.png',
            ]);
        });
        $mailbox = $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('unreadCount')->once()->andReturn(7);
        });

        (new SyncGmailAccount($account))->handle($gmail, $mailbox);

        $account->refresh();
        $this->assertSame(7, $account->unread_count);
        $this->assertSame('https://example.com/a.png', $account->avatar_url);
        $this->assertNotNull($account->last_synced_at);
        $this->assertNull($account->last_error);
    }

    public function test_token_failure_flags_needs_reauth(): void
    {
        $account = GmailAccount::factory()->create();

        $gmail = $this->mock(GmailService::class, function (MockInterface $m): void {
            $m->shouldReceive('profileFor')->once()->andThrow(new TokenRefreshException('revoked'));
        });
        $mailbox = $this->mock(MailboxService::class);

        try {
            (new SyncGmailAccount($account))->handle($gmail, $mailbox);
        } catch (\Throwable) {
            // $this->fail() inside the job throws; that is expected
        }

        $this->assertSame(AccountStatus::NeedsReauth, $account->fresh()->status);
    }

    public function test_rate_limit_is_detected(): void
    {
        $e429 = new GoogleServiceException('rate', 429);
        $this->assertTrue(SyncGmailAccount::isRateLimited($e429));

        $e403 = new GoogleServiceException('rate', 403, null, [['reason' => 'userRateLimitExceeded']]);
        $this->assertTrue(SyncGmailAccount::isRateLimited($e403));

        $e403other = new GoogleServiceException('forbidden', 403, null, [['reason' => 'insufficientPermissions']]);
        $this->assertFalse(SyncGmailAccount::isRateLimited($e403other));

        $e500 = new GoogleServiceException('boom', 500);
        $this->assertFalse(SyncGmailAccount::isRateLimited($e500));
    }

    public function test_rate_limited_sync_rethrows_for_retry(): void
    {
        $account = GmailAccount::factory()->create();

        $gmail = $this->mock(GmailService::class, function (MockInterface $m): void {
            $m->shouldReceive('profileFor')->once()->andThrow(new GoogleServiceException('rate', 429));
        });
        $mailbox = $this->mock(MailboxService::class);

        $this->expectException(GoogleServiceException::class);
        (new SyncGmailAccount($account))->handle($gmail, $mailbox);
    }

    public function test_disconnected_account_is_skipped(): void
    {
        $account = GmailAccount::factory()->needsReauth()->create();

        $gmail = $this->mock(GmailService::class); // nothing called
        $mailbox = $this->mock(MailboxService::class);

        (new SyncGmailAccount($account))->handle($gmail, $mailbox);

        $this->assertTrue(true); // no exception, no calls
    }

    public function test_sync_command_dispatches_jobs_for_connected_accounts(): void
    {
        Bus::fake();

        GmailAccount::factory()->count(2)->create();
        GmailAccount::factory()->needsReauth()->create();

        $this->artisan('mail:sync')->assertSuccessful();

        Bus::assertDispatchedTimes(SyncGmailAccount::class, 2);
    }

    public function test_verify_tokens_command_checks_each_connected_account(): void
    {
        GmailAccount::factory()->count(2)->create();
        GmailAccount::factory()->needsReauth()->create(); // ignored

        $this->mock(GoogleTokenManager::class, function (MockInterface $m): void {
            // Only the 2 connected accounts are checked.
            $m->shouldReceive('accessTokenFor')->twice()->andReturn('ya29.ok');
        });

        $this->artisan('accounts:verify-tokens')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
