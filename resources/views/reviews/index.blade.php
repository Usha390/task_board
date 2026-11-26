<x-layouts.app title="Review Queue">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold">Review Queue</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Submitted work waiting for your decision. The oldest submissions come first.</p>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            @if ($tasks->isEmpty())
                <div class="py-10 text-center">
                    <div class="text-5xl">🔍</div>
                    <p class="mt-4 font-semibold">Nothing to review</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">New submissions will appear here.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="pb-3 font-medium">Task</th>
                                <th class="pb-3 font-medium">Submitted by</th>
                                <th class="pb-3 font-medium">Submitted</th>
                                <th class="pb-3 font-medium">Deadline</th>
                                <th class="pb-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($tasks as $task)
                                @php $isOverdue = $task->deadline->lt(today()); @endphp

                                <tr>
                                    <td class="py-3 pr-4">
                                        <a href="{{ route('tasks.show', $task) }}" class="font-semibold hover:underline">{{ $task->title }}</a>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $task->project->title }}</p>
                                    </td>
                                    <td class="py-3 pr-4">{{ $task->assignee->name }}</td>
                                    <td class="py-3 pr-4">{{ $task->submitted_at ? $task->submitted_at->diffForHumans() : '-' }}</td>
                                    <td class="py-3 pr-4 {{ $isOverdue ? 'font-semibold text-rose-600 dark:text-rose-400' : '' }}">
                                        {{ $task->deadline->format('d M Y') }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <a href="{{ route('tasks.show', $task) }}"
                                           class="accent-gradient rounded-lg px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:opacity-90">
                                            Review
                                        </a>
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