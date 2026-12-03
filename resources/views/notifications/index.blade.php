@php
    $kinds = [
        'assigned' => ['📝', 'bg-sky-100 dark:bg-sky-500/20'],
        'returned' => ['🔧', 'bg-amber-100 dark:bg-amber-500/20'],
        'submitted' => ['📤', 'bg-violet-100 dark:bg-violet-500/20'],
    ];

    $isHead = auth()->user()->isHead();
    $newCount = count($newIds);
@endphp

<x-layouts.app title="Notifications">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold">Notifications</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if ($newCount > 0)
                        You have {{ $newCount }} new {{ $newCount === 1 ? 'notification' : 'notifications' }}.
                    @else
                        You are all caught up.
                    @endif
                </p>
            </div>

            @if ($remainingUnread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            @if ($notifications->isEmpty())
                <div class="py-12 text-center">
                    <div class="text-5xl">🔔</div>
                    <p class="mt-4 font-semibold">No notifications yet</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ $isHead ? 'You will be notified when an employee submits work for your review.' : 'You will be notified when a task is assigned to you or sent back for corrections.' }}
                    </p>
                </div>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($notifications as $notification)
                        @php
                            $kind = $notification->data['kind'] ?? 'assigned';
                            [$icon, $iconBg] = $kinds[$kind] ?? $kinds['assigned'];
                            $isNew = in_array($notification->id, $newIds, true);
                        @endphp

                        <li>
                            <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-start gap-4 px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50 {{ $isNew ? 'bg-blue-50/60 dark:bg-blue-500/10' : '' }}">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg {{ $iconBg }}">{{ $icon }}</span>

                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm {{ $isNew ? 'font-bold' : 'font-medium' }}">
                                            {{ $notification->data['message'] ?? 'Notification' }}
                                        </span>
                                        <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </span>
                                    </span>

                                    @if ($isNew)
                                        <span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-blue-600"></span>
                                    @endif
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{ $notifications->links() }}
    </div>
</x-layouts.app>