<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AccountStatus;
use App\Exceptions\TokenRefreshException;
use App\Models\GmailAccount;
use App\Services\Google\GmailService;
use App\Services\Google\MailboxService;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Refresh one account's profile + unread count.
 *
 * Reliability:
 * - A revoked/expired token (TokenRefreshException) flags the account
 *   needs_reauth and does NOT retry — retrying cannot help.
 * - A Gmail quota / rate-limit error is retried with exponential backoff.
 * - Any other error is recorded on the account and fails the job.
 */
class SyncGmailAccount implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public function __construct(public readonly GmailAccount $account) {}

    /**
     * Backoff (seconds) between retries — eases off under quota pressure.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function handle(GmailService $gmail, MailboxService $mailbox): void
    {
        $account = $this->account->fresh();

        if ($account === null || ! $account->isConnected()) {
            return; // disconnected or deleted since dispatch
        }

        try {
            $profile = $gmail->profileFor($account);
            $unread = $mailbox->unreadCount($account);

            $account->forceFill([
                'google_user_id' => $profile['google_user_id'] ?? $account->google_user_id,
                'avatar_url' => $profile['avatar_url'] ?? $account->avatar_url,
                'unread_count' => $unread,
                'last_error' => null,
                'last_synced_at' => now(),
            ])->save();
        } catch (TokenRefreshException $e) {
            $account->forceFill([
                'status' => AccountStatus::NeedsReauth,
                'last_error' => 'Authentication failed — reconnect required.',
            ])->save();

            Log::warning('Gmail sync: token invalid', ['account_id' => $account->id]);

            $this->fail($e); // terminal: do not retry
        } catch (GoogleServiceException $e) {
            if (self::isRateLimited($e)) {
                throw $e; // let the queue retry with backoff()
            }

            $account->forceFill(['last_error' => 'Sync failed: '.$e->getMessage()])->save();
            Log::error('Gmail sync failed', ['account_id' => $account->id, 'error' => $e->getMessage()]);

            $this->fail($e);
        }
    }

    /**
     * Detect Gmail quota / rate-limit responses (HTTP 429, or 403 with a
     * rate-limit reason).
     */
    public static function isRateLimited(GoogleServiceException $e): bool
    {
        if ($e->getCode() === 429) {
            return true;
        }

        if ($e->getCode() === 403) {
            foreach ($e->getErrors() as $error) {
                $reason = $error['reason'] ?? '';
                if (in_array($reason, ['rateLimitExceeded', 'userRateLimitExceeded'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
