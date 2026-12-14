<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\GmailAccount;
use App\Services\Google\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GmailAccountController extends Controller
{
    public function __construct(private readonly GoogleOAuthService $oauth) {}

    /**
     * Disconnect an account: revoke the grant at Google (best-effort), then
     * soft-delete locally so no token remains in use.
     */
    public function destroy(Request $request, GmailAccount $account): RedirectResponse
    {
        $email = $account->email;

        $revoked = $this->oauth->revoke($account->refresh_token);

        $account->delete(); // soft delete

        Action::create([
            'user_id' => $request->user()?->id,
            'account_id' => $account->id,
            'action' => 'account.disconnected',
            'meta' => ['email' => $email, 'revoked_at_google' => $revoked],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', "Disconnected {$email}.");
    }
}
