<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\WorkloadFlag;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        // ---- Project summary ----
        $projectCounts = Project::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $projectSummary = [
            'active' => (int) $projectCounts->get(Project::STATUS_ACTIVE, 0),
            'completed' => (int) $projectCounts->get(Project::STATUS_COMPLETED, 0),
            'overdue' => Project::where('status', Project::STATUS_ACTIVE)
                ->whereDate('deadline', '<', today())
                ->count(),
        ];

        // ---- Task summary ----
        $taskCounts = Task::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $taskSummary = [
            'total' => (int) $taskCounts->sum(),
            'done' => (int) $taskCounts->get(Task::STATUS_DONE, 0),
            'overdue' => Task::overdue()->count(),
        ];

        $taskSummary['completion'] = $taskSummary['total'] > 0
            ? (int) round($taskSummary['done'] / $taskSummary['total'] * 100)
            : 0;

        $taskChart = [
            'labels' => ['To Do', 'In Progress', 'In Review', 'Done'],
            'values' => [
                (int) $taskCounts->get(Task::STATUS_TODO, 0),
                (int) $taskCounts->get(Task::STATUS_IN_PROGRESS, 0),
                (int) $taskCounts->get(Task::STATUS_REVIEW, 0),
                (int) $taskCounts->get(Task::STATUS_DONE, 0),
            ],
        ];

        // ---- Department wise ----
        $departments = Department::with('head')
            ->withCount([
                'projects as active_projects_count' => function ($query) {
                    $query->where('status', Project::STATUS_ACTIVE);
                },
                'projects as completed_projects_count' => function ($query) {
                    $query->where('status', Project::STATUS_COMPLETED);
                },
            ])
            ->orderBy('name')
            ->get();

        // Prottek department er task (project diye department paowa jay)
        $taskRows = Task::join('projects', 'projects.id', '=', 'tasks.project_id')
            ->selectRaw(
                "projects.department_id as department_id,
                 COUNT(*) as total,
                 SUM(tasks.status = 'done') as done_count,
                 SUM(tasks.status != 'done' AND tasks.deadline < ?) as overdue_count",
                [today()->toDateString()]
            )
            ->groupBy('projects.department_id')
            ->get()
            ->keyBy('department_id');

        // Prottek department e koyjon employee at risk
        $atRiskByDepartment = WorkloadFlag::where('is_at_risk', true)
            ->join('users', 'users.id', '=', 'workload_flags.user_id')
            ->selectRaw('users.department_id as department_id, COUNT(*) as total')
            ->groupBy('users.department_id')
            ->pluck('total', 'department_id');

        $rows = $departments->map(function ($department) use ($taskRows, $atRiskByDepartment) {
            $row = $taskRows->get($department->id);

            $total = (int) ($row->total ?? 0);
            $done = (int) ($row->done_count ?? 0);
            $overdue = (int) ($row->overdue_count ?? 0);

            return [
                'department' => $department,
                'active_projects' => (int) $department->active_projects_count,
                'completed_projects' => (int) $department->completed_projects_count,
                'tasks' => $total,
                'done' => $done,
                'overdue' => $overdue,
                'open' => max(0, $total - $done - $overdue),
                'completion' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'at_risk' => (int) $atRiskByDepartment->get($department->id, 0),
            ];
        });

        $departmentChart = [
            'labels' => $rows->map(fn ($row) => $row['department']->name)->values()->all(),
            'done' => $rows->pluck('done')->values()->all(),
            'open' => $rows->pluck('open')->values()->all(),
            'overdue' => $rows->pluck('overdue')->values()->all(),
        ];

        return view('reports.index', compact(
            'projectSummary',
            'taskSummary',
            'taskChart',
            'rows',
            'departmentChart'
        ));
    }
}