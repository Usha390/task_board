@props(['tasks', 'mode' => 'head', 'viewAllUrl' => null])

<div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-xl dark:bg-rose-500/20">⏰</span>
            <div>
                <h2 class="text-lg font-bold">Overdue tasks</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Past the deadline and not approved yet. Most overdue first.</p>
            </div>
        </div>

        @if ($viewAllUrl && $tasks->isNotEmpty())
            <a href="{{ $viewAllUrl }}" class="shrink-0 text-sm font-semibold text-blue-600 hover:underline dark:text-blue-400">View all</a>
        @endif
    </div>

    @if ($tasks->isEmpty())
        <div class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
            Nothing is overdue right now.
        </div>
    @else
        <ul class="mt-5 divide-y divide-gray-100 dark:divide-gray-700">
            @foreach ($tasks as $task)
                <li class="flex items-center justify-between gap-4 py-3">
                    <div class="min-w-0">
                        @if ($mode === 'director')
                            <a href="{{ route('projects.show', $task->project) }}" class="block truncate font-semibold hover:underline">{{ $task->title }}</a>
                        @else
                            <a href="{{ route('tasks.show', $task) }}" class="block truncate font-semibold hover:underline">{{ $task->title }}</a>
                        @endif
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $task->project->title }} - {{ $task->assignee->name }}</p>
                    </div>

                    <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                        {{ $task->daysOverdue() }} {{ $task->daysOverdue() === 1 ? 'day' : 'days' }} overdue
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</div>