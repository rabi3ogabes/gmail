<?php

declare(strict_types=1);

namespace App\Services\Google;

use Google\Client;

/**
 * Builds a Google API client configured from config/google.php.
 *
 * Isolated behind this factory so the token manager and Gmail service can be
 * unit-tested by swapping the factory binding for one that returns a mock.
 */
class GoogleClientFactory
{
    public function make(): Client
    {
        $client = new Client;
        $client->setClientId((string) config('google.client_id'));
        $client->setClientSecret((string) config('google.client_secret'));
        $client->setRedirectUri((string) config('google.redirect_uri'));
        $client->setScopes((array) config('google.scopes'));
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }
}
