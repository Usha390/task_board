<x-layouts.app title="Reports">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold">Reports</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Company-wide counts of projects and tasks by status, including overdue work.</p>
        </div>

        {{-- Project summary --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Active projects" :value="$projectSummary['active']" icon="📁" color="emerald" />
            <x-stat-card label="Completed projects" :value="$projectSummary['completed']" icon="✅" color="violet" />
            <x-stat-card label="Overdue projects" :value="$projectSummary['overdue']" icon="⏰" color="rose" hint="Active and past the project deadline" />
        </div>

        {{-- Task summary --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total tasks" :value="$taskSummary['total']" icon="🗂️" color="slate" />
            <x-stat-card label="Approved (Done)" :value="$taskSummary['done']" icon="🎯" color="emerald" />
            <x-stat-card label="Overdue tasks" :value="$taskSummary['overdue']" icon="⏰" color="rose" hint="Past the deadline and not approved yet" />
            <x-stat-card label="Completion rate" :value="$taskSummary['completion'] . '%'" icon="📈" color="blue" hint="Approved tasks out of all tasks" />
        </div>

        {{-- Charts --}}
        <div class="grid gap-6 xl:grid-cols-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <h2 class="text-lg font-bold">Tasks by status</h2>

                @if ($taskSummary['total'] === 0)
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">No tasks yet. The chart will appear once tasks are created.</p>
                @else
                    <div class="relative mt-4 h-72" data-chart-box>
                        <canvas id="task-status-chart"></canvas>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <h2 class="text-lg font-bold">Tasks by department</h2>

                @if ($taskSummary['total'] === 0 || $rows->isEmpty())
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">No tasks yet. The chart will appear once tasks are created.</p>
                @else
                     <div class="relative mt-4 h-72" data-chart-box>
                        <canvas id="department-chart"></canvas>
                    </div>
                @endif
            </div>
        </div>

        {{-- Department table --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <h2 class="text-lg font-bold">Department report</h2>

            @if ($rows->isEmpty())
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">No departments yet.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="pb-3 font-medium">Department</th>
                                <th class="pb-3 font-medium">Head</th>
                                <th class="pb-3 text-right font-medium">Active projects</th>
                                <th class="pb-3 text-right font-medium">Completed projects</th>
                                <th class="pb-3 text-right font-medium">Tasks</th>
                                <th class="pb-3 text-right font-medium">Done</th>
                                <th class="pb-3 text-right font-medium">Overdue</th>
                                <th class="pb-3 font-medium">Completion</th>
                                <th class="pb-3 text-right font-medium">At risk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="py-3 pr-4 font-semibold">{{ $row['department']->name }}</td>
                                    <td class="py-3 pr-4">{{ $row['department']->head?->name ?? 'Not appointed' }}</td>
                                    <td class="py-3 text-right">{{ $row['active_projects'] }}</td>
                                    <td class="py-3 text-right">{{ $row['completed_projects'] }}</td>
                                    <td class="py-3 text-right">{{ $row['tasks'] }}</td>
                                    <td class="py-3 text-right">{{ $row['done'] }}</td>
                                    <td class="py-3 text-right {{ $row['overdue'] > 0 ? 'font-semibold text-rose-600 dark:text-rose-400' : '' }}">{{ $row['overdue'] }}</td>
                                    <td class="py-3 pl-4">
                                        <div class="flex items-center gap-3">
                                            <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $row['completion'] }}%"></div>
                                            </div>
                                            <span class="text-xs text-gray-600 dark:text-gray-300">{{ $row['completion'] }}%</span>
                                        </div>
                                    </td>
                                    <td class="py-3 text-right">
                                        @if ($row['at_risk'] > 0)
                                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">{{ $row['at_risk'] }}</span>
                                        @else
                                            <span class="text-gray-400">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div id="reports-data" class="hidden"
             data-tasks='@json($taskChart)'
             data-departments='@json($departmentChart)'></div>
    </div>
</x-layouts.app>