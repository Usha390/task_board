<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Task::with(['project', 'assignee'])->orderBy('deadline');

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

        // ?project=ID hole shudhu oi project er task
        $selectedProject = $request->integer('project');

        if ($selectedProject > 0) {
            $query->where('project_id', $selectedProject);
        }

        $tasksByStatus = $query->get()->groupBy('status');

        return view('board.index', compact('tasksByStatus', 'projects', 'selectedProject'));
    }

    // Employee card drag korle ei method chole (shudhu To Do <-> In Progress)
    public function move(Request $request, Task $task): JsonResponse
    {
        abort_if((int) $task->assignee_id !== (int) Auth::id(), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in([Task::STATUS_TODO, Task::STATUS_IN_PROGRESS])],
        ], [
            'status.in' => 'Employees can only move tasks between To Do and In Progress.',
        ]);

        if (! in_array($task->status, [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS], true)) {
            return response()->json([
                'message' => 'This task is already in review or done, so it cannot be moved.',
            ], 422);
        }

        if ($task->status === $data['status']) {
            return response()->json(['message' => 'The task is already in that column.']);
        }

        $task->update(['status' => $data['status']]);

        // To Do ar In Progress dutoi "pending", tai workload er hisab bodlay na

        return response()->json([
            'message' => $data['status'] === Task::STATUS_IN_PROGRESS
                ? "Started: '{$task->title}'"
                : "Moved back to To Do: '{$task->title}'",
        ]);
    }
}