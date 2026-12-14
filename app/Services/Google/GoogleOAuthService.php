<?php

declare(strict_types=1);

namespace App\Services\Google;

use Google\Service\Oauth2;
use Illuminate\Support\Facades\Http;

/**
 * Drives the OAuth 2.0 authorization-code flow and token revocation.
 *
 * All network-touching steps live here so controllers stay thin and the flow
 * can be faked in tests by swapping this service in the container.
 */
class GoogleOAuthService
{
    public function __construct(private readonly GoogleClientFactory $factory) {}

    /**
     * Build the Google consent-screen URL, carrying an anti-CSRF state value.
     */
    public function authorizationUrl(string $state): string
    {
        $client = $this->factory->make();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    /**
     * Exchange an authorization code for tokens.
     *
     * @return array<string, mixed> Raw Google token payload (access_token,
     *                              refresh_token, scope, expires_in, ...).
     */
    public function exchangeCode(string $code): array
    {
        return $this->factory->make()->fetchAccessTokenWithAuthCode($code);
    }

    /**
     * Resolve the account's identity (email, Google id, avatar) from a token
     * payload returned by exchangeCode().
     *
     * @param  array<string, mixed>  $token
     * @return array{email: string|null, google_user_id: string|null, avatar_url: string|null}
     */
    public function userInfo(array $token): array
    {
        $client = $this->factory->make();
        $client->setAccessToken($token);

        $info = (new Oauth2($client))->userinfo->get();

        return [
            'email' => $info->getEmail(),
            'google_user_id' => $info->getId(),
            'avatar_url' => $info->getPicture(),
        ];
    }

    /**
     * Revoke a token at Google so the grant is fully severed on their side.
     * Best-effort: a failure here must not block local disconnection.
     */
    public function revoke(string $token): bool
    {
        try {
            $response = Http::asForm()->post((string) config('google.revoke_uri'), [
                'token' => $token,
            ]);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
