<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Accounts</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Connect and manage your Gmail accounts in one place.
                </p>
            </div>
            <a href="{{ route('oauth.google.redirect') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3a1 1 0 0 1 1 1v5h5a1 1 0 1 1 0 2h-5v5a1 1 0 1 1-2 0v-5H4a1 1 0 1 1 0-2h5V4a1 1 0 0 1 1-1Z"/></svg>
                Connect Gmail account
            </a>
        </div>
    </x-slot>

    <div class="py-8 space-y-6"
         x-data="{
            query: '',
            toast: @js(session('status') ?: session('error')),
            toastType: '{{ session('error') ? 'error' : 'success' }}',
         }">

        {{-- Toast --}}
        <div x-show="toast" x-cloak x-transition
             x-init="if (toast) setTimeout(() => toast = null, 5000)"
             class="fixed bottom-6 right-6 z-50 max-w-sm">
            <div class="flex items-start gap-3 rounded-xl border px-4 py-3 shadow-card"
                 :class="toastType === 'error'
                    ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300'">
                <span class="mt-0.5 text-sm" x-text="toast"></span>
                <button @click="toast = null" class="ml-auto opacity-60 hover:opacity-100">&times;</button>
            </div>
        </div>

        {{-- KPI cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ([
                ['label' => 'Total accounts', 'value' => $stats['total'], 'dot' => 'bg-brand-500'],
                ['label' => 'Connected', 'value' => $stats['connected'], 'dot' => 'bg-emerald-500'],
                ['label' => 'Needs re-auth', 'value' => $stats['needs_reauth'], 'dot' => 'bg-amber-500'],
            ] as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-white/10 dark:bg-slate-900">
                    <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full {{ $card['dot'] }}"></span>
                        {{ $card['label'] }}
                    </div>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Search --}}
        @if ($accounts->isNotEmpty())
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.4 9.82l3.14 3.14a.75.75 0 1 0 1.06-1.06l-3.14-3.14A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd"/></svg>
                <input type="text" x-model="query" placeholder="Search accounts…"
                       class="w-full rounded-xl border-slate-200 bg-white pl-10 pr-4 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500 dark:border-white/10 dark:bg-slate-900 dark:text-slate-100">
            </div>
        @endif

        {{-- Accounts grid --}}
        @if ($accounts->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white/50 p-14 text-center dark:border-white/15 dark:bg-slate-900/40">
                <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-white/5">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </div>
                <p class="font-medium text-slate-900 dark:text-white">No accounts connected yet</p>
                <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
                    Click <span class="font-medium text-slate-700 dark:text-slate-200">Connect Gmail account</span> to authorize your first account.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($accounts as $account)
                    <div x-show="query === '' || '{{ strtolower($account->email.' '.$account->displayName()) }}'.includes(query.toLowerCase())"
                         x-transition.opacity
                         class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-card transition hover:shadow-lg dark:border-white/10 dark:bg-slate-900">
                        <div class="flex items-start gap-3">
                            @if ($account->avatar_url)
                                <img src="{{ $account->avatar_url }}" alt="" class="h-11 w-11 rounded-full ring-2 ring-white dark:ring-slate-800">
                            @else
                                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-sm font-semibold text-white">
                                    {{ strtoupper(substr($account->email, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ $account->displayName() }}</p>
                                <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $account->email }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $account->status->badgeClasses() }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $account->status->dotClass() }}"></span>
                                {{ $account->status->label() }}
                            </span>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-white/10">
                            <span class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                                @if ($account->last_synced_at)
                                    Synced {{ $account->last_synced_at->diffForHumans() }}
                                @else
                                    Not synced yet
                                @endif
                                @if ($account->isConnected() && $account->unread_count)
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
                                        {{ $account->unread_count }} unread
                                    </span>
                                @endif
                            </span>

                            <div class="flex items-center gap-1.5">
                                @if ($account->isConnected())
                                    <a href="{{ route('accounts.mail.index', $account) }}"
                                       class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-500/10">
                                        Open
                                    </a>
                                @else
                                    <a href="{{ route('oauth.google.redirect') }}"
                                       class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-amber-600 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-500/10">
                                        Reconnect
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('accounts.disconnect', $account) }}"
                                      x-data
                                      @submit.prevent="if (confirm('Disconnect {{ $account->email }}?')) $el.submit()">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                                        Disconnect
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
