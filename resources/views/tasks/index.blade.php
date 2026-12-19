@php
    $isHead = auth()->user()->isHead();
    $filterParams = array_filter(['project' => $selectedProject ?: null]);
@endphp

<x-layouts.app :title="$isHead ? 'Tasks' : 'My Tasks'">
    <div class="space-y-6">
        <div class="space-y-4">
            {{-- Row 1: title (bame) ar New task button (dane) --}}
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold">{{ $isHead ? 'Tasks' : 'My Tasks' }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $isHead ? 'Tasks of your department, assigned to your employees.' : 'Tasks assigned to you.' }}
                    </p>
                </div>

                @if ($isHead)
                    <a href="{{ route('tasks.create') }}"
                       class="accent-gradient rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-90">
                        + New task
                    </a>
                @endif
            </div>

            {{-- Row 2: filter gulo (bame) --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 text-sm">
                    <a href="{{ route('tasks.index', $filterParams) }}"
                       class="rounded-full px-3 py-1.5 font-semibold {{ $filter === 'overdue' ? 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600' : 'bg-blue-600 text-white' }}">
                        All tasks
                    </a>
                    <a href="{{ route('tasks.index', $filterParams + ['filter' => 'overdue']) }}"
                       class="rounded-full px-3 py-1.5 font-semibold {{ $filter === 'overdue' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600' }}">
                        Overdue
                    </a>
                </div>

                @if ($projects->isNotEmpty())
                    <form method="GET" action="{{ route('tasks.index') }}" class="flex items-center gap-2">
                        @if ($filter === 'overdue')
                            <input type="hidden" name="filter" value="overdue">
                        @endif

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
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            @if ($tasks->isEmpty())
                <div class="py-10 text-center">
                    @if ($filter === 'overdue')
                        <div class="text-5xl">🎉</div>
                        <p class="mt-4 font-semibold">No overdue tasks</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Everything is on time.</p>
                    @else
                        <div class="text-5xl">✅</div>
                        <p class="mt-4 font-semibold">No tasks yet</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ $isHead ? 'Create a task and assign it to one of your employees.' : 'When your Department Head assigns work, it will show up here.' }}
                        </p>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="pb-3 font-medium">Task</th>
                                @if ($isHead)
                                    <th class="pb-3 font-medium">Assigned to</th>
                                @endif
                                <th class="pb-3 font-medium">Priority</th>
                                <th class="pb-3 font-medium">Deadline</th>
                                <th class="pb-3 font-medium">Status</th>
                                <th class="pb-3 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($tasks as $task)
                                @php $isOverdue = $task->isOverdue(); @endphp

                                <tr class="{{ $isOverdue ? 'bg-rose-50/60 dark:bg-rose-500/5' : '' }}">
                                    <td class="py-3 pr-4">
                                        <a href="{{ route('tasks.show', $task) }}" class="font-semibold hover:underline">{{ $task->title }}</a>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $task->project->title }}</p>
                                    </td>
                                    @if ($isHead)
                                        <td class="py-3 pr-4">{{ $task->assignee->name }}</td>
                                    @endif
                                    <td class="py-3 pr-4"><x-priority-badge :priority="$task->priority" /></td>
                                    <td class="py-3 pr-4">
                                        <span class="{{ $isOverdue ? 'font-semibold text-rose-600 dark:text-rose-400' : '' }}">
                                            {{ $task->deadline->format('d M Y') }}
                                        </span>
                                        @if ($isOverdue)
                                            <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                                {{ $task->daysOverdue() }}d overdue
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4"><x-status-badge :status="$task->status" /></td>
                                    <td class="py-3 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('tasks.show', $task) }}"
                                               class="font-semibold text-blue-600 hover:underline dark:text-blue-400">View</a>

                                            @if ($isHead && $task->status !== 'done')
                                                <a href="{{ route('tasks.edit', $task) }}"
                                                   class="font-semibold text-blue-600 hover:underline dark:text-blue-400">Edit</a>

                                                @php
                                                    $deleteText = $task->status === 'review'
                                                        ? "Delete \"{$task->title}\"? This task has a submission waiting for review, and it will be lost."
                                                        : "Delete \"{$task->title}\"? This cannot be undone.";
                                                @endphp

                                                <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                                                      onsubmit='return confirm(@json($deleteText))'>
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-semibold text-rose-600 hover:underline dark:text-rose-400">
                                                        Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>