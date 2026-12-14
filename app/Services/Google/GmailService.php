<?php

declare(strict_types=1);

namespace App\Services\Google;

use App\Models\GmailAccount;
use Google\Service\Gmail;
use Google\Service\Oauth2;

/**
 * Entry point for acting on a connected Gmail account.
 *
 * Phase 2 provides the authorized client plumbing and a profile lookup used by
 * the OAuth connect flow (Phase 3). Message read/send/search/label operations
 * are added in Phase 5 on top of `gmailFor()`.
 */
class GmailService
{
    public function __construct(private readonly GoogleTokenManager $tokens) {}

    /**
     * An authorized Gmail API service bound to the given account.
     */
    public function gmailFor(GmailAccount $account): Gmail
    {
        return new Gmail($this->tokens->authorizedClient($account));
    }

    /**
     * Basic profile for the account (email + Google user id), via the
     * authorized client. Used to confirm identity after connecting.
     *
     * @return array{email: string|null, google_user_id: string|null, avatar_url: string|null}
     */
    public function profileFor(GmailAccount $account): array
    {
        $oauth = new Oauth2($this->tokens->authorizedClient($account));
        $info = $oauth->userinfo->get();

        return [
            'email' => $info->getEmail(),
            'google_user_id' => $info->getId(),
            'avatar_url' => $info->getPicture(),
        ];
    }
}
