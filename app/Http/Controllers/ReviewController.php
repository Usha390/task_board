<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Notifications\TaskNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReviewController extends Controller
{
    // Review Queue: nijer department er submit kora task, purono age
    public function index(): View
    {
        $user = Auth::user();

        $tasks = Task::with(['project', 'assignee'])
            ->where('status', Task::STATUS_REVIEW)
            ->whereHas('project', function ($query) use ($user) {
                $query->where('department_id', $user->department_id);
            })
            ->orderBy('submitted_at')
            ->get();

        return view('reviews.index', compact('tasks'));
    }

    public function approve(Task $task): RedirectResponse
    {
        $this->ensureCanReview($task);

        if ($task->status !== Task::STATUS_REVIEW) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'Only tasks that are in review can be approved.');
        }

        $task->update([
            'status' => Task::STATUS_DONE,
            'feedback' => null,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
        ]);

        // Shob task Done hole project nijei Completed hobe
        $project = $task->project;
        $project->refreshStatus();

        $message = "Approved: '{$task->title}'.";

        if ($project->status === Project::STATUS_COMPLETED) {
            $message .= " All tasks of '{$project->title}' are approved, so the project is now completed.";
        }

        // Phase 12: workload hisab (approve er por pending kome na, Review age-i pending chilo na)

        return redirect()
            ->route('reviews.index')
            ->with('success', $message);
    }

    public function requestCorrections(Request $request, Task $task): RedirectResponse
    {
        $this->ensureCanReview($task);

        if ($task->status !== Task::STATUS_REVIEW) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'Only tasks that are in review can be sent back for corrections.');
        }

        $data = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ], [
            'feedback.required' => 'Please explain what needs to be corrected.',
        ]);

        $task->update([
            'status' => Task::STATUS_IN_PROGRESS,
            'feedback' => $data['feedback'],
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
        ]);

        // Employee ke correction notification
        $task->assignee->notify(
            new TaskNotification($task, 'returned', "Corrections requested on '{$task->title}': " . Str::limit($data['feedback'], 120))
        );

        // Phase 12: employee er workload abar hisab (task abar pending hoyeche)

        return redirect()
            ->route('reviews.index')
            ->with('success', "Corrections requested for '{$task->title}'. It is back with {$task->assignee->name} in In Progress.");
    }

    // Nijer department er task, ar nijer task nije approve kora jabe na
    private function ensureCanReview(Task $task): void
    {
        $task->loadMissing('project');

        abort_if((int) $task->project->department_id !== (int) Auth::user()->department_id, 403);
        abort_if((int) $task->assignee_id === (int) Auth::id(), 403);
    }
}