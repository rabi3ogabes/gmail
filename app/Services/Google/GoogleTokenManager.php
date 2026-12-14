<?php

declare(strict_types=1);

namespace App\Services\Google;

use App\Exceptions\TokenRefreshException;
use App\Models\GmailAccount;
use Google\Client;

/**
 * Produces short-lived access tokens from a stored (encrypted) refresh token.
 *
 * Access tokens are never persisted. They are fetched on demand and cached in
 * memory for the lifetime of the request only. If Google rejects the refresh
 * token, the account is flagged needs_reauth and a TokenRefreshException is
 * thrown so callers can prompt reconnection.
 */
class GoogleTokenManager
{
    /** @var array<int, array{access_token: string, expires_at: int}> */
    private array $cache = [];

    public function __construct(private readonly GoogleClientFactory $factory) {}

    /**
     * Return a valid access token for the account, refreshing if needed.
     *
     * @throws TokenRefreshException
     */
    public function accessTokenFor(GmailAccount $account): string
    {
        $cached = $this->cache[$account->id] ?? null;
        if ($cached !== null && $cached['expires_at'] > now()->timestamp + 30) {
            return $cached['access_token'];
        }

        $client = $this->factory->make();
        $token = $client->fetchAccessTokenWithRefreshToken($account->refresh_token);

        if (! is_array($token) || isset($token['error']) || empty($token['access_token'])) {
            $account->markNeedsReauth();

            $reason = is_array($token) ? ($token['error'] ?? 'unknown_error') : 'invalid_response';
            throw new TokenRefreshException(
                "Could not refresh access token for {$account->email}: {$reason}"
            );
        }

        $expiresIn = (int) ($token['expires_in'] ?? 3600);
        $this->cache[$account->id] = [
            'access_token' => $token['access_token'],
            'expires_at' => now()->timestamp + $expiresIn,
        ];

        return $token['access_token'];
    }

    /**
     * A Google client already authorized to act as the given account.
     *
     * @throws TokenRefreshException
     */
    public function authorizedClient(GmailAccount $account): Client
    {
        $client = $this->factory->make();
        $client->setAccessToken(['access_token' => $this->accessTokenFor($account)]);

        return $client;
    }
}
