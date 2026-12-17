@php
    $isEdit = $task !== null;
    $assigneeLocked = $assigneeLocked ?? false;
    $inputClass = 'mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white';

    // Edit e project age-i fixed, tai tar deadline ekhanei jana jay
    $projectDeadline = $isEdit ? $task->project->deadline->format('Y-m-d') : null;
@endphp

<div>
    <label for="project_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Project</label>

    @if ($isEdit)
        <p class="mt-1 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-700/50">{{ $task->project->title }}</p>
    @else
        <select id="project_id" name="project_id" required class="{{ $inputClass }}">
            <option value="">Select a project</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}"
                        data-deadline="{{ $project->deadline->format('Y-m-d') }}"
                        data-deadline-label="{{ $project->deadline->format('d M Y') }}"
                    @selected((string) old('project_id', $selectedProject ?: '') === (string) $project->id)>
                    {{ $project->title }}
                </option>
            @endforeach
        </select>
        @error('project_id')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif
</div>

<div>
    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Task title</label>
    <input id="title" type="text" name="title" value="{{ old('title', $task?->title) }}" required maxlength="150"
           class="{{ $inputClass }}">
    @error('title')
        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Description (optional)</label>
    <textarea id="description" name="description" rows="4" maxlength="2000"
              class="{{ $inputClass }}">{{ old('description', $task?->description) }}</textarea>
    @error('description')
        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="assignee_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Assign to</label>

    @if ($assigneeLocked)
        <p class="mt-1 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-700/50">
            {{ $task->assignee->name }}
            <span class="block text-xs text-gray-500 dark:text-gray-400">
                Tasks that are in review or done keep their assignee.
            </span>
        </p>
    @else
        <select id="assignee_id" name="assignee_id" required class="{{ $inputClass }}">
            <option value="">Select an employee</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}"
                    @selected((string) old('assignee_id', $task?->assignee_id) === (string) $employee->id)>
                    {{ $employee->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Only active employees of your department are listed.</p>
        @error('assignee_id')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    @endif
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Priority</label>
        <select id="priority" name="priority" required class="{{ $inputClass }}">
            @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $value => $label)
                <option value="{{ $value }}" @selected(old('priority', $task?->priority ?? 'medium') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('priority')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="deadline" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Deadline</label>
        <input id="deadline" type="date" name="deadline" value="{{ old('deadline', $task?->deadline?->format('Y-m-d')) }}" required
               @if (! $isEdit) min="{{ today()->toDateString() }}" @endif
               @if ($projectDeadline) max="{{ $projectDeadline }}" @endif
               class="{{ $inputClass }}">

        <p id="deadline-hint" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            @if ($isEdit)
                The project deadline is {{ $task->project->deadline->format('d M Y') }}. Later dates cannot be selected.
            @else
                Pick a project first. Dates after the project deadline cannot be selected.
            @endif
        </p>

        @error('deadline')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>

@unless ($isEdit)
    <script>
        (function () {
            const projectSelect = document.getElementById('project_id');
            const deadlineInput = document.getElementById('deadline');
            const hint = document.getElementById('deadline-hint');

            if (!projectSelect || !deadlineInput || !hint) {
                return;
            }

            const today = deadlineInput.min;

            const update = () => {
                const option = projectSelect.options[projectSelect.selectedIndex];
                const projectDeadline = option ? option.dataset.deadline : '';

                if (!projectDeadline) {
                    deadlineInput.removeAttribute('max');
                    hint.textContent = 'Pick a project first. Dates after the project deadline cannot be selected.';
                    hint.className = 'mt-1 text-xs text-gray-500 dark:text-gray-400';
                    return;
                }

                // Project deadline er pore er tarikh gulo grey hoye jay
                deadlineInput.max = projectDeadline;

                // Ager select kora tarikh project deadline er pore hole muche dai
                if (deadlineInput.value && deadlineInput.value > projectDeadline) {
                    deadlineInput.value = '';
                }

                if (projectDeadline < today) {
                    hint.textContent = 'This project deadline (' + option.dataset.deadlineLabel + ') has already passed. Ask the Director to extend it before adding tasks.';
                    hint.className = 'mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400';
                } else {
                    hint.textContent = 'The project deadline is ' + option.dataset.deadlineLabel + '. Later dates cannot be selected.';
                    hint.className = 'mt-1 text-xs text-gray-500 dark:text-gray-400';
                }
            };

            projectSelect.addEventListener('change', update);
            update();
        })();
    </script>
@endunless