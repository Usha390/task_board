<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\WorkloadFlag;

class WorkloadService
{
    // Ekjon employee er workload hisab kore flag save kore
    public function recalculate(User $user): WorkloadFlag
    {
        $minPending = (int) config('taskboard.burnout.min_pending');
        $minDueSoon = (int) config('taskboard.burnout.min_due_soon');
        $days = (int) config('taskboard.burnout.due_soon_days');

        $today = today();
        $limit = $today->copy()->addDays($days);

        // Pending = To Do + In Progress
        $pending = Task::where('assignee_id', $user->id)
            ->whereIn('status', [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS]);

        $pendingCount = (clone $pending)->count();

        // Due soon = pending er moddhe aaj theke next N din er moddhe deadline
        $dueSoonCount = (clone $pending)
            ->whereDate('deadline', '>=', $today)
            ->whereDate('deadline', '<=', $limit)
            ->count();

        return WorkloadFlag::updateOrCreate(
            ['user_id' => $user->id],
            [
                'pending_count' => $pendingCount,
                'due_soon_count' => $dueSoonCount,
                'is_at_risk' => $pendingCount >= $minPending && $dueSoonCount >= $minDueSoon,
            ]
        );
    }

    // User id diye (task theke ashe), shudhu employee der jonno
    public function recalculateForUserId(?int $userId): void
    {
        if (! $userId) {
            return;
        }

        $user = User::find($userId);

        if ($user && $user->role === User::ROLE_EMPLOYEE) {
            $this->recalculate($user);
        }
    }

    // Shob active employee (scheduled check e use hoy)
    public function recalculateAll(): int
    {
        $employees = User::where('role', User::ROLE_EMPLOYEE)
            ->where('is_active', true)
            ->get();

        foreach ($employees as $employee) {
            $this->recalculate($employee);
        }

        // Ar active employee na (deactivate ba Head hoyeche), tader flag muche dai
        WorkloadFlag::whereNotIn('user_id', $employees->pluck('id'))->delete();

        return $employees->count();
    }
}