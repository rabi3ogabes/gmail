<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\TokenRefreshException;
use App\Models\Action;
use App\Models\GmailAccount;
use App\Services\Google\MailboxService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Per-account Gmail: inbox, read, compose/send, search, labels.
 *
 * Every action that touches Google is wrapped so a revoked token (which marks
 * the account needs_reauth) sends the admin back to the dashboard with a clear
 * "reconnect" message instead of a 500.
 */
class MailController extends Controller
{
    public function __construct(private readonly MailboxService $mailbox) {}

    public function index(Request $request, GmailAccount $account): View|RedirectResponse
    {
        if ($guard = $this->ensureConnected($account)) {
            return $guard;
        }

        $query = $request->string('q')->toString();
        $pageToken = $request->string('page')->toString() ?: null;

        return $this->guarded($account, fn () => view('mail.index', [
            'account' => $account,
            'query' => $query,
            'result' => $this->mailbox->list($account, $query ?: null, $pageToken),
        ]));
    }

    public function show(GmailAccount $account, string $message): View|RedirectResponse
    {
        if ($guard = $this->ensureConnected($account)) {
            return $guard;
        }

        return $this->guarded($account, fn () => view('mail.show', [
            'account' => $account,
            'message' => $this->mailbox->get($account, $message),
            'labels' => $this->mailbox->labels($account),
        ]));
    }

    public function create(GmailAccount $account): View|RedirectResponse
    {
        if ($guard = $this->ensureConnected($account)) {
            return $guard;
        }

        return view('mail.create', ['account' => $account]);
    }

    public function store(Request $request, GmailAccount $account): RedirectResponse
    {
        if ($guard = $this->ensureConnected($account)) {
            return $guard;
        }

        $data = $request->validate([
            'to' => ['required', 'string', 'email:rfc'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        return $this->guarded($account, function () use ($request, $account, $data) {
            $id = $this->mailbox->send($account, $data['to'], $data['subject'], $data['body']);

            Action::create([
                'user_id' => $request->user()?->id,
                'account_id' => $account->id,
                'action' => 'mail.sent',
                'meta' => ['to' => $data['to'], 'message_id' => $id],
                'ip_address' => $request->ip(),
            ]);

            return redirect()
                ->route('accounts.mail.index', $account)
                ->with('status', "Message sent to {$data['to']}.");
        });
    }

    public function updateLabels(Request $request, GmailAccount $account, string $message): RedirectResponse
    {
        if ($guard = $this->ensureConnected($account)) {
            return $guard;
        }

        $data = $request->validate([
            'add' => ['array'],
            'add.*' => ['string'],
            'remove' => ['array'],
            'remove.*' => ['string'],
        ]);

        return $this->guarded($account, function () use ($account, $message, $data) {
            $this->mailbox->modifyLabels($account, $message, $data['add'] ?? [], $data['remove'] ?? []);

            return redirect()
                ->route('accounts.mail.show', [$account, $message])
                ->with('status', 'Labels updated.');
        });
    }

    /**
     * Block mail actions on accounts that are not currently connected.
     */
    private function ensureConnected(GmailAccount $account): ?RedirectResponse
    {
        if (! $account->isConnected()) {
            return redirect()
                ->route('dashboard')
                ->with('error', "{$account->email} needs to be reconnected before you can use it.");
        }

        return null;
    }

    /**
     * Run a Google-touching closure, converting token failures into a friendly
     * redirect.
     */
    private function guarded(GmailAccount $account, \Closure $callback): View|RedirectResponse
    {
        try {
            return $callback();
        } catch (TokenRefreshException) {
            return redirect()
                ->route('dashboard')
                ->with('error', "{$account->email} could not authenticate with Google. Please reconnect it.");
        }
    }
}
