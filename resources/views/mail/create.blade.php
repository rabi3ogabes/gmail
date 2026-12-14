<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <a href="{{ route('accounts.mail.index', $account) }}" class="text-sm text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">&larr; Inbox</a>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">New message</h1>
                <p class="truncate text-sm text-slate-500 dark:text-slate-400">Sending as {{ $account->email }}</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('accounts.mail.store', $account) }}"
              class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-card dark:border-white/10 dark:bg-slate-900">
            @csrf

            <div>
                <label for="to" class="block text-sm font-medium text-slate-700 dark:text-slate-200">To</label>
                <input id="to" name="to" type="email" required value="{{ old('to') }}" placeholder="recipient@example.com"
                       class="mt-1 w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">
                @error('to') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="subject" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Subject</label>
                <input id="subject" name="subject" type="text" required value="{{ old('subject') }}" maxlength="255"
                       class="mt-1 w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">
                @error('subject') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="body" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Message</label>
                <textarea id="body" name="body" rows="12" required placeholder="Write your message…"
                          class="mt-1 w-full rounded-xl border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-white/10 dark:bg-slate-800 dark:text-slate-100">{{ old('body') }}</textarea>
                @error('body') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('accounts.mail.index', $account) }}" class="rounded-xl px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5">Cancel</a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-110">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M3.105 2.289a.75.75 0 0 0-.826.95l1.414 4.926A1.5 1.5 0 0 0 5.135 9.25h6.115a.75.75 0 0 1 0 1.5H5.135a1.5 1.5 0 0 0-1.442 1.085l-1.414 4.926a.75.75 0 0 0 .826.95 28.897 28.897 0 0 0 15.293-7.155.75.75 0 0 0 0-1.113A28.897 28.897 0 0 0 3.105 2.289Z"/></svg>
                    Send message
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
