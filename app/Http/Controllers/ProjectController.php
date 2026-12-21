<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
        public function index(Request $request): View
    {
        $user = Auth::user();

        // Dropdown shudhu Director er jonno (Head er list to nijer department er)
        $departments = $user->isDirector()
            ? Department::orderBy('name')->get()
            : collect();

        $selectedDepartment = $user->isDirector() ? $request->integer('department') : 0;

        $projects = Project::with('department')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => function ($query) {
                    $query->where('status', Task::STATUS_DONE);
                },
            ])
            ->when($user->isHead(), function ($query) use ($user) {
                $query->where('department_id', $user->department_id);
            })
            ->when($selectedDepartment > 0, function ($query) use ($selectedDepartment) {
                $query->where('department_id', $selectedDepartment);
            })
            ->orderByRaw("status = 'completed'")
            ->orderBy('deadline')
            ->get();

        return view('projects.index', compact('projects', 'departments', 'selectedDepartment'));
    }
    public function show(Project $project): View
    {
        $this->ensureCanView($project);

        $project->load(['department.head', 'creator']);

        $tasks = $project->tasks()
            ->with('assignee')
            ->orderBy('deadline')
            ->get();

        $statusCounts = $project->tasks()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('projects.show', compact('project', 'tasks', 'statusCounts'));
    }

    public function create(): View|RedirectResponse
    {
        $departments = $this->departmentsWithHead();

        if ($departments->isEmpty()) {
            return redirect()
                ->route('employees.index')
                ->with('error', 'Appoint a Department Head first. A project can only be assigned to a department that has a Head.');
        }

        return view('projects.create', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNotNull('head_id')],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
        ]);

        Project::create([
            ...$data,
            'created_by' => Auth::id(),
            'status' => Project::STATUS_ACTIVE,
        ]);

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project created successfully.');
    }

    public function edit(Project $project): View
    {
        $departments = $this->departmentsWithHead();
        $hasTasks = $project->tasks()->exists();
        $project->load('department');

        return view('projects.edit', compact('project', 'departments', 'hasTasks'));
    }

        public function update(Request $request, Project $project): RedirectResponse
    {
        $hasTasks = $project->tasks()->exists();

        // Project er deadline kono task er deadline er age hote parbe na
        $latestTaskDeadline = $project->tasks()->max('deadline');

        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'deadline' => [
                'bail',
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($latestTaskDeadline) {
                    if (! $latestTaskDeadline) {
                        return;
                    }

                    $latest = \Illuminate\Support\Carbon::parse($latestTaskDeadline)->startOfDay();

                    if (\Illuminate\Support\Carbon::parse($value)->startOfDay()->lt($latest)) {
                        $fail('Some tasks end on ' . $latest->format('d M Y') . ', so the project deadline cannot be earlier than that.');
                    }
                },
            ],
        ];

        // Task thakle department bodlano jabe na
        if (! $hasTasks) {
            $rules['department_id'] = ['required', Rule::exists('departments', 'id')->whereNotNull('head_id')];
        }

        $data = $request->validate($rules);

        $project->update($data);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }
public function destroy(Project $project): RedirectResponse
    {
        // Approved (Done) task thakle delete kora jabe na
        $approved = $project->tasks()->where('status', Task::STATUS_DONE)->count();

        if ($approved > 0) {
            return back()->with('error', "'{$project->title}' has {$approved} approved task(s), so it cannot be deleted.");
        }

        $title = $project->title;
        $taskCount = $project->tasks()->count();

        // Task gulor submission file er folder
        $directories = $project->tasks()
            ->whereNotNull('submission_file')
            ->pluck('submission_file')
            ->map(fn ($path) => dirname($path))
            ->all();

        DB::transaction(function () use ($project) {
            // Ek ek kore delete, jate prottek employee er workload abar hisab hoy
            $project->tasks->each->delete();

            $project->delete();
        });

        // File muche dai (database ager pore, karon file rollback hoy na)
        foreach ($directories as $directory) {
            Storage::disk('local')->deleteDirectory($directory);
        }

        $message = "Project '{$title}' was deleted.";

        if ($taskCount > 0) {
            $message .= " Its {$taskCount} " . ($taskCount === 1 ? 'task was' : 'tasks were') . ' deleted too.';
        }

        return redirect()
            ->route('projects.index')
            ->with('success', $message);
    }

    // Jei department e Head ache sudhu sei department gulo
    private function departmentsWithHead(): Collection
    {
        return Department::whereNotNull('head_id')->orderBy('name')->get();
    }

    // Head sudhu nijer department er project dekhte parbe
    private function ensureCanView(Project $project): void
    {
        $user = Auth::user();

        abort_if($user->isHead() && (int) $project->department_id !== (int) $user->department_id, 403);
    }
}