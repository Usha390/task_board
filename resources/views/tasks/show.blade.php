@php
    $user = auth()->user();
    $isHead = $user->isHead();
    $isOverdue = $task->status !== 'done' && $task->deadline->lt(today());
    $canSubmit = $user->isEmployee() && in_array($task->status, ['todo', 'in_progress'], true);
    $hasSubmission = in_array($task->status, ['review', 'done'], true) && $task->submission_note;
    $wasReturned = $task->feedback && in_array($task->status, ['todo', 'in_progress'], true);
    $inputClass = 'mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white';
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

        @if ($wasReturned)
            <div class="rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:ring-amber-500/30">
                <p class="text-lg font-bold text-amber-800 dark:text-amber-200">Corrections requested</p>
                <p class="text-xs text-amber-700 dark:text-amber-300">
                    By {{ $task->reviewer?->name ?? 'the Department Head' }}{{ $task->reviewed_at ? ' ' . $task->reviewed_at->diffForHumans() : '' }}
                </p>
                <p class="mt-3 whitespace-pre-line text-sm text-amber-900 dark:text-amber-100">{{ $task->feedback }}</p>
            </div>
        @endif

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <h2 class="text-lg font-bold">Description</h2>

            @if ($task->description)
                <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $task->description }}</p>
            @else
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">No description was added for this task.</p>
            @endif
        </div>

        @if ($hasSubmission)
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <h2 class="text-lg font-bold">Submitted work</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Submitted by {{ $task->submitter?->name ?? $task->assignee->name }}{{ $task->submitted_at ? ' ' . $task->submitted_at->diffForHumans() : '' }}
                </p>

                <p class="mt-4 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $task->submission_note }}</p>

                @if ($task->submission_file || $task->submission_link)
                    <div class="mt-4 flex flex-wrap gap-3">
                        @if ($task->submission_file)
                            <a href="{{ route('tasks.file', $task) }}"
                               class="rounded-lg bg-sky-50 px-3 py-2 text-sm font-semibold text-sky-700 ring-1 ring-sky-200 hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/30">
                                Download file: {{ basename($task->submission_file) }}
                            </a>
                        @endif

                        @if ($task->submission_link)
                            <a href="{{ $task->submission_link }}" target="_blank" rel="noopener noreferrer"
                               class="rounded-lg bg-violet-50 px-3 py-2 text-sm font-semibold text-violet-700 ring-1 ring-violet-200 hover:bg-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-500/30">
                                Open link
                            </a>
                        @endif
                    </div>
                @endif

                @if ($task->status === 'review' && ! $isHead)
                    <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                        Your Department Head will review this submission.
                    </p>
                @endif

                @if ($task->status === 'done')
                    <p class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30">
                        Approved by {{ $task->reviewer?->name ?? 'the Department Head' }}{{ $task->reviewed_at ? ' on ' . $task->reviewed_at->format('d M Y') : '' }}.
                    </p>
                @endif
            </div>
        @endif

        @if ($canSubmit)
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <h2 class="text-lg font-bold">{{ $wasReturned ? 'Fix and submit again' : 'Submit your work' }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Add a short completion note. You can also attach a file or share a link. The task will move to Review.
                </p>

                <form method="POST" action="{{ route('tasks.submit', $task) }}" enctype="multipart/form-data"
                      class="mt-5 space-y-5"
                      onsubmit="return confirm('Submit this task for review? You will not be able to change it until your Department Head responds.')">
                    @csrf

                    <div>
                        <label for="submission_note" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Completion note</label>
                        <textarea id="submission_note" name="submission_note" rows="4" maxlength="1000" required
                                  class="{{ $inputClass }}">{{ old('submission_note', $task->submission_note) }}</textarea>
                        @error('submission_note')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="submission_link" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Link (optional)</label>
                        <input id="submission_link" type="text" name="submission_link" maxlength="2000"
                               value="{{ old('submission_link', $task->submission_link) }}" placeholder="https://"
                               class="{{ $inputClass }}">
                        @error('submission_link')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="submission_file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">File (optional)</label>
                        <input id="submission_file" type="file" name="submission_file"
                               class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-semibold dark:text-gray-300 dark:file:bg-gray-700 dark:file:text-gray-100">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            PDF, Word, Excel, PowerPoint, text, CSV, JPG, PNG or ZIP. Up to 2 MB.
                            @if ($task->submission_file)
                                Current file: {{ basename($task->submission_file) }} (kept unless you upload a new one).
                            @endif
                        </p>
                        @error('submission_file')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="accent-gradient rounded-lg px-5 py-2 font-semibold text-white shadow-sm hover:opacity-90">
                        Submit for review
                    </button>
                </form>
            </div>
        @endif

        @if ($isHead && $task->status === 'review')
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <h2 class="text-lg font-bold">Your decision</h2>

                <form method="POST" action="{{ route('tasks.approve', $task) }}" class="mt-4"
                      onsubmit="return confirm('Approve this work and mark the task as Done?')">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-5 py-2 font-semibold text-white shadow-sm hover:bg-emerald-700">
                        Approve
                    </button>
                </form>

                <div class="my-6 border-t border-gray-200 dark:border-gray-700"></div>

                <form method="POST" action="{{ route('tasks.corrections', $task) }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="feedback" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Or request corrections (the task goes back to In Progress)
                        </label>
                        <textarea id="feedback" name="feedback" rows="3" maxlength="1000" required
                                  placeholder="Explain what needs to be corrected"
                                  class="{{ $inputClass }}">{{ old('feedback') }}</textarea>
                        @error('feedback')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="rounded-lg bg-amber-500 px-5 py-2 font-semibold text-white shadow-sm hover:bg-amber-600">
                        Request corrections
                    </button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>