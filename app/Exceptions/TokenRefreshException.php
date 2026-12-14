<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a Gmail account's refresh token can no longer produce an access
 * token (revoked, expired, or consent withdrawn). The account is marked
 * needs_reauth before this is thrown.
 */
class TokenRefreshException extends RuntimeException {}
