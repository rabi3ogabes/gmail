<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\GmailAccount;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $accounts = GmailAccount::query()->orderBy('email')->get();

        $stats = [
            'total' => $accounts->count(),
            'connected' => $accounts->where('status', AccountStatus::Connected)->count(),
            'needs_reauth' => $accounts->where('status', AccountStatus::NeedsReauth)->count(),
        ];

        return view('dashboard', [
            'accounts' => $accounts,
            'stats' => $stats,
        ]);
    }
}
