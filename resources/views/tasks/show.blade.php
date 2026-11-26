@php
    $isHead = auth()->user()->isHead();
    $isOverdue = $task->status !== 'done' && $task->deadline->lt(today());
@endphp

<x-layouts.app :title="$task->title">
    <div class="space-y-6">
        <a href="{{ route('tasks.index') }}" class="text-sm text-gray-600 hover:underline dark:text-gray-300">Back to tasks</a>
         @if ($isHead && $task->status === 'done')
            <div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30">
                This task is approved, so it can no longer be edited or deleted.
            </div>
        @endif
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-extrabold">{{ $task->title }}</h1>
                        <x-status-badge :status="$task->status" />
                        <x-priority-badge :priority="$task->priority" />

                        @if ($isOverdue)
                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Overdue</span>
                        @endif
                    </div>
                </div>

                                @if ($isHead && $task->status !== 'done')
                    @php
                        $deleteText = $task->status === 'review'
                            ? "Delete \"{$task->title}\"? This task has a submission waiting for review, and it will be lost."
                            : "Delete \"{$task->title}\"? This cannot be undone.";
                    @endphp

                    <div class="flex items-center gap-3">
                        <a href="{{ route('tasks.edit', $task) }}"
                           class="accent-gradient rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-90">
                            Edit task
                        </a>

                        <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                              onsubmit='return confirm(@json($deleteText))'>
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700">
                                Delete task
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <dl class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-violet-50 p-4 ring-1 ring-violet-200 dark:bg-violet-500/10 dark:ring-violet-500/30">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Project</dt>
                    <dd class="mt-1 font-bold text-violet-700 dark:text-violet-300">
                        @if ($isHead)
                            <a href="{{ route('projects.show', $task->project) }}" class="hover:underline">{{ $task->project->title }}</a>
                        @else
                            {{ $task->project->title }}
                        @endif
                    </dd>
                </div>
                <div class="rounded-xl bg-sky-50 p-4 ring-1 ring-sky-200 dark:bg-sky-500/10 dark:ring-sky-500/30">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Assigned to</dt>
                    <dd class="mt-1 font-bold text-sky-700 dark:text-sky-300">{{ $task->assignee->name }}</dd>
                </div>
                <div class="rounded-xl p-4 ring-1 {{ $isOverdue ? 'bg-rose-50 ring-rose-200 dark:bg-rose-500/10 dark:ring-rose-500/30' : 'bg-amber-50 ring-amber-200 dark:bg-amber-500/10 dark:ring-amber-500/30' }}">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Deadline</dt>
                    <dd class="mt-1 font-bold {{ $isOverdue ? 'text-rose-700 dark:text-rose-300' : 'text-amber-700 dark:text-amber-300' }}">
                        {{ $task->deadline->format('d M Y') }}
                    </dd>
                </div>
                <div class="rounded-xl bg-teal-50 p-4 ring-1 ring-teal-200 dark:bg-teal-500/10 dark:ring-teal-500/30">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Created by</dt>
                    <dd class="mt-1 font-bold text-teal-700 dark:text-teal-300">{{ $task->creator->name }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <h2 class="text-lg font-bold">Description</h2>

            @if ($task->description)
                <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $task->description }}</p>
            @else
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">No description was added for this task.</p>
            @endif
        </div>
    </div>
</x-layouts.app>