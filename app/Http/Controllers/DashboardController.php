<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GmailAccount;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $accounts = GmailAccount::query()
            ->orderBy('email')
            ->get();

        return view('dashboard', [
            'accounts' => $accounts,
        ]);
    }
}
