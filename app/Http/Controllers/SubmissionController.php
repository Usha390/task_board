<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Notifications\TaskNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function submit(Request $request, Task $task): RedirectResponse
    {
        // Shudhu je employee ke task deya hoyeche
        abort_if((int) $task->assignee_id !== (int) Auth::id(), 403);

        if (! in_array($task->status, [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS], true)) {
            return redirect()
                ->route('tasks.show', $task)
                ->with('error', 'This task has already been submitted or approved.');
        }

        $data = $request->validate([
            'submission_note' => ['required', 'string', 'max:1000'],
            'submission_link' => ['nullable', 'url:http,https', 'max:2000'],
            'submission_file' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,zip',
                'max:2048',
            ],
        ], [
            'submission_note.required' => 'Please write a short completion note before submitting.',
            'submission_link.url' => 'Please enter a full link starting with http:// or https://',
            'submission_file.mimes' => 'Allowed file types: PDF, Word, Excel, PowerPoint, text, CSV, JPG, PNG and ZIP.',
            'submission_file.max' => 'The file must not be larger than 2 MB.',
            'submission_file.uploaded' => 'The file could not be uploaded. It may be larger than the server allows.',
        ]);

        // File na dile purono file (jodi thake) thakbe
        $filePath = $task->submission_file;

        if ($request->hasFile('submission_file')) {
            $file = $request->file('submission_file');
            $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';

            // Notun file dile purono file muche dai
            if ($filePath) {
                Storage::disk('local')->deleteDirectory(dirname($filePath));
            }

            // extension() file er ashol dhoron theke ney, user er deya naam theke na
            $filePath = $file->storeAs(
                'submissions/' . $task->id . '/' . now()->format('YmdHis'),
                $name . '.' . $file->extension(),
                'local'
            );
        }

        $task->update([
            'submission_note' => $data['submission_note'],
            'submission_link' => $data['submission_link'] ?? null,
            'submission_file' => $filePath,
            'submitted_at' => now(),
            'submitted_by' => Auth::id(),
            'status' => Task::STATUS_REVIEW,
            'feedback' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);

        // Department Head ke notification
        $task->loadMissing('project.department.head');
        $task->project->department->head?->notify(
            new TaskNotification($task, 'submitted', "{$task->assignee->name} submitted '{$task->title}' for review")
        );

        // Phase 12: employee er workload abar hisab kora hobe

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Your work was submitted for review.');
    }

    // Submission file download (shudhu Head ar oi task er employee)
    public function file(Task $task): StreamedResponse
    {
        $user = Auth::user();
        $task->loadMissing('project');

        $allowed = $user->isHead()
            ? (int) $task->project->department_id === (int) $user->department_id
            : (int) $task->assignee_id === (int) $user->id;

        abort_unless($allowed, 403);
        abort_if(! $task->submission_file || ! Storage::disk('local')->exists($task->submission_file), 404);

        return Storage::disk('local')->download($task->submission_file, basename($task->submission_file));
    }
}