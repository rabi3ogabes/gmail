<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('dashboard') }}" class="text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">&larr; Accounts</a>
                <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ $account->displayName() }}</h1>
                <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $account->email }}</p>
            </div>
            <a href="{{ route('accounts.mail.create', $account) }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M2.695 14.763 1.5 18.5l3.737-1.195a2 2 0 0 0 .8-.497l10.11-10.11a1.5 1.5 0 0 0 0-2.121l-1.03-1.03a1.5 1.5 0 0 0-2.121 0L2.695 11.56a2 2 0 0 0-.497.8Z"/></svg>
                Compose
            </a>
        </div>
    </x-slot>

    <div class="py-8 space-y-5">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        {{-- Search --}}
        <form method="GET" action="{{ route('accounts.mail.index', $account) }}" class="relative">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.4 9.82l3.14 3.14a.75.75 0 1 0 1.06-1.06l-3.14-3.14A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd"/></svg>
            <input type="text" name="q" value="{{ $query }}" placeholder="Search mail (Gmail syntax, e.g. from:boss is:unread)"
                   class="w-full rounded-xl border-slate-200 bg-white pl-10 pr-24 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500 dark:border-white/10 dark:bg-slate-900 dark:text-slate-100">
            <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700 dark:bg-white/10 dark:hover:bg-white/20">Search</button>
        </form>

        {{-- Messages --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-900">
            @forelse ($result['messages'] as $m)
                <a href="{{ route('accounts.mail.show', [$account, $m['id']]) }}"
                   class="flex items-start gap-3 border-b border-slate-100 px-4 py-3.5 transition last:border-b-0 hover:bg-slate-50 dark:border-white/5 dark:hover:bg-white/5">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $m['unread'] ? 'bg-brand-500' : 'bg-transparent' }}"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <p class="truncate {{ $m['unread'] ? 'font-semibold text-slate-900 dark:text-white' : 'font-medium text-slate-700 dark:text-slate-200' }}">
                                {{ $m['from_name'] ?: $m['from'] }}
                            </p>
                            <span class="shrink-0 text-xs text-slate-400">{{ $m['date'] ? \Illuminate\Support\Carbon::parse($m['date'])->diffForHumans() : '' }}</span>
                        </div>
                        <p class="truncate text-sm {{ $m['unread'] ? 'text-slate-800 dark:text-slate-100' : 'text-slate-600 dark:text-slate-300' }}">{{ $m['subject'] }}</p>
                        <p class="truncate text-sm text-slate-400 dark:text-slate-500">{{ $m['snippet'] }}</p>
                    </div>
                </a>
            @empty
                <div class="p-12 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ $query ? 'No messages match your search.' : 'No messages found.' }}
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($result['nextPageToken'])
            <div class="flex justify-center">
                <a href="{{ route('accounts.mail.index', array_filter([$account->id, 'q' => $query, 'page' => $result['nextPageToken']])) }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-white/5">
                    Load more &rarr;
                </a>
            </div>
        @endif
    </div>
</x-app-layout>
