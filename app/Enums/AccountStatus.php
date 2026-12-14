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
     * Full set of Tailwind utilities for the status pill (light + dark).
     * These exact tokens are safelisted in tailwind.config.js.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Connected => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
            self::NeedsReauth => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
            self::Disconnected => 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-500/10 dark:text-slate-300 dark:ring-slate-400/20',
        };
    }

    /**
     * Small status dot color.
     */
    public function dotClass(): string
    {
        return match ($this) {
            self::Connected => 'bg-emerald-500',
            self::NeedsReauth => 'bg-amber-500',
            self::Disconnected => 'bg-slate-400',
        };
    }
}
