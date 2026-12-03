@php
    $user = auth()->user();
    $unread = $user->isDirector() ? 0 : $user->unreadNotifications()->count();
@endphp

@unless ($user->isDirector())
    <a href="{{ route('notifications.index') }}"
       class="relative rounded-lg border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700"
       aria-label="Notifications">
        🔔
        @if ($unread > 0)
            <span class="absolute -right-2 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-xs font-bold text-white">
                {{ $unread > 99 ? '99+' : $unread }}
            </span>
        @endif
    </a>
@endunless