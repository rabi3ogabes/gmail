<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Google OAuth 2.0 / Gmail API
    |--------------------------------------------------------------------------
    |
    | Credentials come from a Google Cloud project with the Gmail API enabled.
    | See the README for setup. Never commit real values — keep them in .env.
    |
    */

    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/oauth/google/callback'),

    /*
    | Scopes requested at consent time. gmail.modify covers read + label +
    | message state changes; gmail.send covers sending. userinfo.* lets us
    | identify the account (email, profile picture).
    */
    'scopes' => [
        'https://www.googleapis.com/auth/gmail.readonly',
        'https://www.googleapis.com/auth/gmail.send',
        'https://www.googleapis.com/auth/gmail.modify',
        'https://www.googleapis.com/auth/userinfo.email',
        'https://www.googleapis.com/auth/userinfo.profile',
    ],

    // Revoke endpoint used when disconnecting an account.
    'revoke_uri' => 'https://oauth2.googleapis.com/revoke',

];
