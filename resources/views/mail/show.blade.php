<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('accounts.mail.index', $account) }}" class="text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">&larr; Inbox</a>
            <a href="{{ route('accounts.mail.create', $account) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:brightness-110">Compose</a>
        </div>
    </x-slot>

    <div class="py-8">
        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-900">
            {{-- Header --}}
            <div class="border-b border-slate-100 p-6 dark:border-white/10">
                <h1 class="text-xl font-semibold text-slate-900 dark:text-white">{{ $message['subject'] }}</h1>
                <div class="mt-3 space-y-1 text-sm text-slate-500 dark:text-slate-400">
                    <p><span class="font-medium text-slate-700 dark:text-slate-200">From:</span> {{ $message['from'] }}</p>
                    <p><span class="font-medium text-slate-700 dark:text-slate-200">To:</span> {{ $message['to'] }}</p>
                    @if ($message['date'])
                        <p><span class="font-medium text-slate-700 dark:text-slate-200">Date:</span> {{ \Illuminate\Support\Carbon::parse($message['date'])->format('M j, Y g:i A') }}</p>
                    @endif
                </div>

                {{-- Labels --}}
                @php
                    $userLabels = collect($labels)->where('type', 'user');
                    $applied = $userLabels->whereIn('id', $message['label_ids'])->values();
                    $available = $userLabels->whereNotIn('id', $message['label_ids'])->values();
                @endphp
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach ($applied as $label)
                        <form method="POST" action="{{ route('accounts.mail.labels', [$account, $message['id']]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="remove[]" value="{{ $label['id'] }}">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 ring-1 ring-inset ring-brand-600/20 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/20">
                                {{ $label['name'] }}
                                <span class="opacity-60">&times;</span>
                            </button>
                        </form>
                    @endforeach

                    @if ($available->isNotEmpty())
                        <form method="POST" action="{{ route('accounts.mail.labels', [$account, $message['id']]) }}" class="flex items-center gap-1">
                            @csrf @method('PATCH')
                            <select name="add[]" class="rounded-lg border-slate-200 py-1 text-xs dark:border-white/10 dark:bg-slate-800 dark:text-slate-200">
                                @foreach ($available as $label)
                                    <option value="{{ $label['id'] }}">{{ $label['name'] }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-700 dark:bg-white/10 dark:hover:bg-white/20">Add label</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Body (sandboxed: no scripts, no same-origin) --}}
            <div class="p-6">
                @if (! empty($message['html']))
                    <iframe title="Message body" class="h-[60vh] w-full rounded-lg border border-slate-100 bg-white dark:border-white/10"
                            sandbox srcdoc="{{ $message['html'] }}"></iframe>
                @elseif (! empty($message['text']))
                    <pre class="whitespace-pre-wrap break-words font-sans text-sm text-slate-700 dark:text-slate-200">{{ $message['text'] }}</pre>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">This message has no readable body.</p>
                @endif
            </div>

            {{-- Attachments --}}
            @if (! empty($message['attachments']))
                <div class="border-t border-slate-100 p-6 dark:border-white/10">
                    <p class="mb-3 text-sm font-medium text-slate-700 dark:text-slate-200">Attachments</p>
                    <ul class="space-y-2">
                        @foreach ($message['attachments'] as $att)
                            <li class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-white/10">
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path d="M8 4a3 3 0 0 1 6 0v6a5 5 0 0 1-10 0V6a1 1 0 1 1 2 0v4a3 3 0 0 0 6 0V4a1 1 0 1 0-2 0v6a1 1 0 1 1-2 0V4Z"/></svg>
                                <span class="truncate text-slate-700 dark:text-slate-200">{{ $att['filename'] }}</span>
                                <span class="ml-auto text-xs text-slate-400">{{ number_format($att['size'] / 1024, 1) }} KB</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
