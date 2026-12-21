<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Task::with(['project', 'assignee'])
            ->orderByRaw("status = 'done'")
            ->orderBy('deadline');

        // ?filter=overdue hole shudhu overdue task
        $filter = $request->query('filter') === 'overdue' ? 'overdue' : 'all';

        if ($filter === 'overdue') {
            $query->overdue();
        }

        if ($user->isHead()) {
            // Head: nijer department er shob task ar shob project
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('department_id', $user->department_id);
            });

            $projects = Project::where('department_id', $user->department_id)
                ->orderBy('title')
                ->get();
        } else {
            // Employee: shudhu nijer task, ar shudhu je project gulote tar task ache
            $query->where('assignee_id', $user->id);

            $projects = Project::whereHas('tasks', function ($q) use ($user) {
                $q->where('assignee_id', $user->id);
            })->orderBy('title')->get();
        }

        // ?project=ID hole shudhu oi project er task (Head ar Employee duijoner jonno)
        $selectedProject = $request->integer('project');

        if ($selectedProject > 0) {
            $query->where('project_id', $selectedProject);
        }

        $tasks = $query->get();

        return view('tasks.index', compact('tasks', 'projects', 'selectedProject', 'filter'));
    }

    public function show(Task $task): View
    {
        $this->ensureCanView($task);

        $task->load(['project.department', 'assignee', 'creator']);

        // Ei task er unread notification gulo read kore dai
        Auth::user()->unreadNotifications
            ->filter(fn ($notification) => (int) ($notification->data['task_id'] ?? 0) === (int) $task->id)
            ->each->markAsRead();

        return view('tasks.show', compact('task'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        $projects = $this->assignableProjects($user);
        $employees = $this->departmentEmployees($user);

        if ($projects->isEmpty()) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'There are no projects in your department yet.');
        }

        if ($employees->isEmpty()) {
            return redirect()
                ->route('tasks.index')
                ->with('error', 'Your department has no active employees yet. Ask the Director to add employees first.');
        }

        return view('tasks.create', [
            'projects' => $projects,
            'employees' => $employees,
            'selectedProject' => $request->integer('project'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            // Nijer department er je kono project (Active ba Completed)
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')->where('department_id', $user->department_id),
            ],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assignee_id' => ['required', $this->assigneeRule($user->department_id)],
            'priority' => ['required', Rule::in([Task::PRIORITY_LOW, Task::PRIORITY_MEDIUM, Task::PRIORITY_HIGH])],
            'deadline' => [
                'bail',
                'required',
                'date',
                'after_or_equal:today',
                $this->withinProjectDeadline(Project::find((int) $request->input('project_id'))),
            ],
        ]);

        $task = Task::create([
            ...$data,
            'created_by' => $user->id,
            'status' => Task::STATUS_TODO,
        ]);

        // Completed project e notun task dile project abar Active hoy
        $project = Project::find($task->project_id);
        $reopened = $project->status === Project::STATUS_COMPLETED;
        $project->refreshStatus();

        // Assignee ke notification
        User::find($task->assignee_id)?->notify(
            new TaskNotification($task, 'assigned', "New task assigned to you: '{$task->title}'")
        );

        $message = 'Task created and assigned successfully.';

        if ($reopened) {
            $message .= " The project '{$project->title}' was completed, so it is Active again.";
        }

        return redirect()
            ->route('tasks.index')
            ->with('success', $message);
    }

    public function edit(Task $task): View|RedirectResponse
    {
        $this->ensureHeadOwns($task);

        if ($task->status === Task::STATUS_DONE) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'Approved (Done) tasks cannot be edited.');
        }

        $task->load('project');

        return view('tasks.edit', [
            'task' => $task,
            'employees' => $this->departmentEmployees(Auth::user()),
            'assigneeLocked' => $this->isAssigneeLocked($task),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->ensureHeadOwns($task);

        if ($task->status === Task::STATUS_DONE) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'Approved (Done) tasks cannot be edited.');
        }

        $user = Auth::user();

        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', Rule::in([Task::PRIORITY_LOW, Task::PRIORITY_MEDIUM, Task::PRIORITY_HIGH])],
            'deadline' => ['bail', 'required', 'date', $this->withinProjectDeadline($task->project)],
        ];

        // Review ba Done task er assignee bodlano jabe na
        if (! $this->isAssigneeLocked($task)) {
            $rules['assignee_id'] = ['required', $this->assigneeRule($user->department_id)];
        }

        $data = $request->validate($rules);

        // Notun employee ke dile kaj abar To Do theke shuru hobe
        $assigneeChanged = isset($data['assignee_id']) && (int) $data['assignee_id'] !== (int) $task->assignee_id;

        if ($assigneeChanged) {
            $data['status'] = Task::STATUS_TODO;
        }

        $task->update($data);

        // Notun assignee ke notification
        if ($assigneeChanged) {
            User::find($task->assignee_id)?->notify(
                new TaskNotification($task, 'assigned', "A task was reassigned to you: '{$task->title}'")
            );
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->ensureHeadOwns($task);

        if ($task->status === Task::STATUS_DONE) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'Approved (Done) tasks cannot be deleted.');
        }

        $title = $task->title;
        $project = $task->project;

        // Submission file thakle muche dai
        if ($task->submission_file) {
            Storage::disk('local')->deleteDirectory(dirname($task->submission_file));
        }

        $task->delete();

        // Baki shob task Done hole project nijei Completed hobe
        $project->refreshStatus();

        return redirect()
            ->route('tasks.index')
            ->with('success', "Task '{$title}' was deleted.");
    }

    // Nijer department er shob project (Active ar Completed dutoi)
    private function assignableProjects(User $user): Collection
    {
        return Project::where('department_id', $user->department_id)
            ->orderBy('title')
            ->get();
    }

    // Shudhu nijer department er active employee
    private function departmentEmployees(User $user): Collection
    {
        return User::where('department_id', $user->department_id)
            ->where('role', User::ROLE_EMPLOYEE)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    // Assignee obosshoi ei department er active employee hote hobe
    private function assigneeRule(?int $departmentId): Exists
    {
        return Rule::exists('users', 'id')
            ->where('role', User::ROLE_EMPLOYEE)
            ->where('department_id', $departmentId)
            ->where('is_active', true);
    }

    private function isAssigneeLocked(Task $task): bool
    {
        return ! in_array($task->status, [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS], true);
    }

    // Task er deadline project er deadline er pore hote parbe na
    private function withinProjectDeadline(?Project $project): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($project) {
            if (! $project) {
                return;
            }

            $taskDate = \Illuminate\Support\Carbon::parse($value)->startOfDay();

            if ($taskDate->gt($project->deadline->copy()->startOfDay())) {
                $fail('The task deadline cannot be later than the project deadline (' . $project->deadline->format('d M Y') . ').');
            }
        };
    }

    // Head: nijer department er task. Employee: nijer task.
    private function ensureCanView(Task $task): void
    {
        $user = Auth::user();

        if ($user->isHead()) {
            $task->loadMissing('project');
            abort_if((int) $task->project->department_id !== (int) $user->department_id, 403);

            return;
        }

        abort_if((int) $task->assignee_id !== (int) $user->id, 403);
    }

    private function ensureHeadOwns(Task $task): void
    {
        $task->loadMissing('project');

        abort_if((int) $task->project->department_id !== (int) Auth::user()->department_id, 403);
    }
}