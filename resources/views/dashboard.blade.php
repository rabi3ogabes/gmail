<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Connected accounts') }}
            </h2>
            <a href="{{ route('oauth.google.redirect') }}"
               class="inline-flex items-center gap-2 rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                + Connect Gmail account
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                @forelse ($accounts as $account)
                    <div class="flex items-center justify-between gap-4 p-4 border-b last:border-b-0">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($account->avatar_url)
                                <img src="{{ $account->avatar_url }}" alt="" class="h-9 w-9 rounded-full">
                            @else
                                <div class="h-9 w-9 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 text-sm">
                                    {{ strtoupper(substr($account->email, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-medium text-gray-900">{{ $account->displayName() }}</p>
                                <p class="truncate text-sm text-gray-500">{{ $account->email }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            @php($color = $account->status->color())
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                bg-{{ $color }}-100 text-{{ $color }}-800">
                                {{ $account->status->label() }}
                            </span>

                            <form method="POST" action="{{ route('accounts.disconnect', $account) }}"
                                  onsubmit="return confirm('Disconnect {{ $account->email }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="text-sm text-red-600 hover:text-red-800">
                                    Disconnect
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-gray-500">
                        <p class="mb-2 font-medium text-gray-700">No accounts connected yet</p>
                        <p class="text-sm">Click <span class="font-medium">Connect Gmail account</span> to add one.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
