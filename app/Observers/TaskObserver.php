<?php

namespace App\Observers;

use App\Models\Task;
use App\Services\WorkloadService;

class TaskObserver
{
    // Task toiri ba update (status, deadline, assignee jai bodlak)
    public function saved(Task $task): void
    {
        $workload = app(WorkloadService::class);

        $workload->recalculateForUserId($task->assignee_id);

        // Reassign hole ager employee er workload o abar hisab
        if ($task->wasChanged('assignee_id')) {
            $workload->recalculateForUserId($task->getOriginal('assignee_id'));
        }
    }

    public function deleted(Task $task): void
    {
        app(WorkloadService::class)->recalculateForUserId($task->assignee_id);
    }
}