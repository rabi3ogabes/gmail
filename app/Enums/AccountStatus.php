<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountStatus: string
{
    case Connected = 'connected';
    case NeedsReauth = 'needs_reauth';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Connected',
            self::NeedsReauth => 'Needs re-auth',
            self::Disconnected => 'Disconnected',
        };
    }

    /**
     * Tailwind color token used for the status pill in the dashboard (Phase 4).
     */
    public function color(): string
    {
        return match ($this) {
            self::Connected => 'green',
            self::NeedsReauth => 'amber',
            self::Disconnected => 'gray',
        };
    }
}
