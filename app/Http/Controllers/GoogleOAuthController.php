<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\Action;
use App\Models\GmailAccount;
use App\Services\Google\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Google OAuth 2.0 authorization-code flow: start consent, handle callback,
 * and persist the account with an encrypted refresh token.
 */
class GoogleOAuthController extends Controller
{
    public function __construct(private readonly GoogleOAuthService $oauth) {}

    /**
     * Start the consent flow. A random `state` is stored in the session and
     * verified on return to defend against CSRF.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($this->oauth->authorizationUrl($state));
    }

    /**
     * Handle Google's redirect back to the app.
     */
    public function callback(Request $request): RedirectResponse
    {
        // User declined consent, or Google returned an error.
        if ($request->filled('error')) {
            return $this->fail('Connection cancelled: '.$request->string('error'));
        }

        // Verify anti-CSRF state (single-use).
        $expected = $request->session()->pull('google_oauth_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->fail('Invalid authorization state. Please try connecting again.');
        }

        if (! $request->filled('code')) {
            return $this->fail('No authorization code was returned by Google.');
        }

        $token = $this->oauth->exchangeCode((string) $request->query('code'));

        if (! is_array($token) || isset($token['error']) || empty($token['access_token'])) {
            $reason = is_array($token) ? ($token['error'] ?? 'unknown error') : 'invalid response';

            return $this->fail("Could not complete authorization: {$reason}.");
        }

        // A refresh token is required for durable, one-click access. We request
        // prompt=consent + access_type=offline, so one should always be present.
        if (empty($token['refresh_token'])) {
            return $this->fail(
                'Google did not return a refresh token. Remove MailHub from the account\'s '
                .'third-party access at myaccount.google.com and connect again.'
            );
        }

        $profile = $this->oauth->userInfo($token);

        if (empty($profile['email'])) {
            return $this->fail('Could not read the account email from Google.');
        }

        // Match by email across soft-deleted rows so reconnecting a previously
        // disconnected account restores it in place rather than failing on the
        // unique email constraint.
        $account = GmailAccount::withTrashed()->firstOrNew(['email' => $profile['email']]);
        $account->google_user_id = $profile['google_user_id'];
        $account->avatar_url = $profile['avatar_url'];
        $account->refresh_token = $token['refresh_token'];
        $account->scopes = isset($token['scope'])
            ? explode(' ', (string) $token['scope'])
            : config('google.scopes');
        $account->status = AccountStatus::Connected;
        $account->deleted_at = null; // restore if it had been disconnected
        $account->save();

        Action::create([
            'user_id' => $request->user()?->id,
            'account_id' => $account->id,
            'action' => 'account.connected',
            'meta' => ['email' => $account->email],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', "Connected {$account->email}.");
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('dashboard')->with('error', $message);
    }
}
