<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Exceptions\TokenRefreshException;
use App\Models\GmailAccount;
use App\Services\Google\GoogleClientFactory;
use App\Services\Google\GoogleTokenManager;
use Google\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GoogleTokenManagerTest extends TestCase
{
    use RefreshDatabase;

    private function managerReturning(mixed $tokenResult, int $expectCalls = 1): GoogleTokenManager
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->times($expectCalls)
            ->andReturn($tokenResult);

        $factory = Mockery::mock(GoogleClientFactory::class);
        $factory->shouldReceive('make')->andReturn($client);

        return new GoogleTokenManager($factory);
    }

    public function test_returns_fresh_access_token(): void
    {
        $account = GmailAccount::factory()->create();
        $manager = $this->managerReturning([
            'access_token' => 'ya29.fresh-token',
            'expires_in' => 3600,
        ]);

        $this->assertSame('ya29.fresh-token', $manager->accessTokenFor($account));
    }

    public function test_access_token_is_cached_within_request(): void
    {
        $account = GmailAccount::factory()->create();
        // expectCalls = 1 proves the second call is served from cache.
        $manager = $this->managerReturning([
            'access_token' => 'ya29.cached',
            'expires_in' => 3600,
        ], expectCalls: 1);

        $first = $manager->accessTokenFor($account);
        $second = $manager->accessTokenFor($account);

        $this->assertSame($first, $second);
    }

    public function test_marks_account_needs_reauth_and_throws_on_refresh_failure(): void
    {
        $account = GmailAccount::factory()->create();
        $manager = $this->managerReturning([
            'error' => 'invalid_grant',
            'error_description' => 'Token has been expired or revoked.',
        ]);

        try {
            $manager->accessTokenFor($account);
            $this->fail('Expected TokenRefreshException was not thrown.');
        } catch (TokenRefreshException $e) {
            $this->assertStringContainsString('invalid_grant', $e->getMessage());
        }

        $this->assertSame(AccountStatus::NeedsReauth, $account->fresh()->status);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
