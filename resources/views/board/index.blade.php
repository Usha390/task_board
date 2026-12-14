@php
    $user = auth()->user();
    $isHead = $user->isHead();
    $canDrag = $user->isEmployee();

    $columns = [
        'todo' => [
            'label' => 'To Do',
            'header' => 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-100',
            'body' => 'bg-slate-100 dark:bg-slate-800/60',
        ],
        'in_progress' => [
            'label' => 'In Progress',
            'header' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-100',
            'body' => 'bg-blue-50 dark:bg-blue-950/40',
        ],
        'review' => [
            'label' => 'Review',
            'header' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-100',
            'body' => 'bg-amber-50 dark:bg-amber-950/40',
        ],
        'done' => [
            'label' => 'Done',
            'header' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-100',
            'body' => 'bg-emerald-50 dark:bg-emerald-950/40',
        ],
    ];
@endphp

<x-layouts.app :title="$isHead ? 'Kanban Board' : 'My Board'">
    <div class="space-y-6">
        <div class="space-y-4">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $isHead ? 'Kanban Board' : 'My Board' }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if ($isHead)
                        The tasks of your department. Employees move their own cards; you approve submitted work from the review screen.
                    @else
                        Drag a card between To Do and In Progress. To send a task to Review, open it and submit your work.
                    @endif
                </p>
            </div>

            @if ($projects->isNotEmpty())
                <form method="GET" action="{{ route('board.index') }}" class="flex items-center gap-2">
                    <label for="project" class="text-sm text-gray-500 dark:text-gray-400">Project</label>
                    <select id="project" name="project" onchange="this.form.submit()"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="">All projects</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected($selectedProject === $project->id)>{{ $project->title }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <div id="board" data-move-url="{{ route('board.move', ['task' => '__ID__']) }}"
             class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">

            @foreach ($columns as $status => $column)
                @php $items = $tasksByStatus->get($status, collect()); @endphp

                <div class="overflow-hidden rounded-2xl ring-1 ring-gray-200 dark:ring-gray-700">
                    <div class="flex items-center justify-between px-4 py-3 {{ $column['header'] }}">
                        <h2 class="font-bold">{{ $column['label'] }}</h2>
                        <span data-count="{{ $status }}"
                              class="rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-bold dark:bg-black/30">{{ $items->count() }}</span>
                    </div>

                    <div class="board-list min-h-32 space-y-3 p-3 {{ $column['body'] }}" data-status="{{ $status }}">
                        <p class="board-empty py-6 text-center text-sm text-gray-500 dark:text-gray-400 {{ $items->isNotEmpty() ? 'hidden' : '' }}">
                            No tasks
                        </p>

                        @foreach ($items as $task)
                            @php
                                $locked = ! ($canDrag && in_array($task->status, ['todo', 'in_progress'], true));
                                $overdue = $task->isOverdue();
                            @endphp

                            <div data-id="{{ $task->id }}" data-locked="{{ $locked ? 1 : 0 }}"
                                 class="board-card rounded-xl p-3 shadow-sm ring-1 {{ $overdue ? 'bg-rose-50 ring-rose-300 dark:bg-rose-500/10 dark:ring-rose-500/40' : 'bg-white ring-gray-200 dark:bg-gray-800 dark:ring-gray-700' }} {{ $locked ? '' : 'cursor-grab active:cursor-grabbing' }}">
                                <a href="{{ route('tasks.show', $task) }}" class="font-semibold hover:underline">{{ $task->title }}</a>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $task->project->title }}</p>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <x-priority-badge :priority="$task->priority" />
                                    <span class="text-xs {{ $overdue ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-gray-600 dark:text-gray-300' }}">
                                        {{ $task->deadline->format('d M Y') }}
                                    </span>
                                    @if ($overdue)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Overdue</span>
                                    @endif
                                    @if ($task->feedback && $task->status === 'in_progress')
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Corrections requested</span>
                                    @endif
                                </div>

                                @if ($isHead)
                                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Assigned to {{ $task->assignee->name }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>