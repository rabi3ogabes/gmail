<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Jobs\SyncGmailAccount;
use App\Models\GmailAccount;
use Illuminate\Console\Command;

class SyncAccountsCommand extends Command
{
    protected $signature = 'mail:sync {--account= : Sync only this account id}';

    protected $description = 'Queue a profile + unread sync for connected Gmail accounts';

    public function handle(): int
    {
        $query = GmailAccount::query()->where('status', AccountStatus::Connected);

        if ($id = $this->option('account')) {
            $query->whereKey($id);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            $this->info('No connected accounts to sync.');

            return self::SUCCESS;
        }

        foreach ($accounts as $account) {
            SyncGmailAccount::dispatch($account);
        }

        $this->info("Queued sync for {$accounts->count()} account(s).");

        return self::SUCCESS;
    }
}
