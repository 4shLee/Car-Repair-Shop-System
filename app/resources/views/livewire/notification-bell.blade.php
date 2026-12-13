<div class="relative">
    <button type="button" wire:click="toggle"
        class="relative inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
        aria-label="Open staff notifications" aria-expanded="{{ $open ? 'true' : 'false' }}">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-1 -right-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                {{ $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <div class="absolute right-0 z-40 mt-2 w-80 sm:w-96 rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Staff Alerts</h2>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                        Mark all read
                    </button>
                @endif
            </div>
            <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                @forelse ($notifications as $notification)
                    <div class="px-4 py-3 {{ $notification->read_at ? 'bg-white' : 'bg-amber-50/50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Alert' }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>
                            @unless ($notification->read_at)
                                <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                    class="shrink-0 text-[11px] font-medium text-slate-500 hover:text-slate-800">
                                    Read
                                </button>
                            @endunless
                        </div>
                        @if (! empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}" class="mt-1.5 inline-block text-xs font-semibold text-indigo-600 hover:underline">
                                View item
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-slate-500">No alerts at the moment.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
