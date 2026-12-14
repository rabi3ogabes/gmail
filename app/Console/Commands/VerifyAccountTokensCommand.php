<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Exceptions\TokenRefreshException;
use App\Models\GmailAccount;
use App\Services\Google\GoogleTokenManager;
use Illuminate\Console\Command;

/**
 * Proactively detect revoked/expired refresh tokens. Attempts a token refresh
 * for each connected account; GoogleTokenManager flags any failures as
 * needs_reauth, so the dashboard prompts reconnection before the admin hits an
 * error mid-task.
 */
class VerifyAccountTokensCommand extends Command
{
    protected $signature = 'accounts:verify-tokens';

    protected $description = 'Check each connected account token and flag ones that need re-auth';

    public function handle(GoogleTokenManager $tokens): int
    {
        $accounts = GmailAccount::query()->where('status', AccountStatus::Connected)->get();
        $flagged = 0;

        foreach ($accounts as $account) {
            try {
                $tokens->accessTokenFor($account); // marks needs_reauth on failure
            } catch (TokenRefreshException) {
                $flagged++;
                $this->warn("Flagged for re-auth: {$account->email}");
            }
        }

        $this->info("Checked {$accounts->count()} account(s); {$flagged} need re-auth.");

        return self::SUCCESS;
    }
}
