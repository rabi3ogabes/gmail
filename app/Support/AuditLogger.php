<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Action;
use Illuminate\Http\Request;

/**
 * Central audit logger. Records actions to the `actions` table.
 *
 * Security: callers must never pass tokens, passwords, or other secrets
 * in $meta. This recorder does not inspect or redact values — keep secrets
 * out at the call site.
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(string $action, ?int $userId = null, ?int $accountId = null, array $meta = []): Action
    {
        return Action::create([
            'user_id' => $userId,
            'account_id' => $accountId,
            'action' => $action,
            'meta' => $meta ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }
}
