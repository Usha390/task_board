<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user->notifications()->paginate(15);

        // Ekhon je gulo notun (unread), seta mone rakhi, tarpor read kore dai
        $newIds = $notifications->getCollection()
            ->whereNull('read_at')
            ->pluck('id')
            ->all();

        $notifications->getCollection()
            ->whereNull('read_at')
            ->each->markAsRead();

        return view('notifications.index', [
            'notifications' => $notifications,
            'newIds' => $newIds,
            // Onno page e ekhono unread thakle (15 er beshi hole)
            'remainingUnread' => $user->unreadNotifications()->count(),
        ]);
    }

    // Notification e click korle read hoy ar task e niye jay
    public function open(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();

        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        $task = Task::with('project')->find($notification->data['task_id'] ?? 0);

        $canView = $task && (
            $user->isHead()
                ? (int) $task->project->department_id === (int) $user->department_id
                : (int) $task->assignee_id === (int) $user->id
        );

        if (! $canView) {
            return redirect()
                ->route('notifications.index')
                ->with('error', 'You can no longer open that task. It may have been deleted or reassigned.');
        }

        return redirect()->route('tasks.show', $task);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'All notifications were marked as read.');
    }
}