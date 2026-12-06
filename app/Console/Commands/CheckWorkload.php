<?php

namespace App\Console\Commands;

use App\Services\WorkloadService;
use Illuminate\Console\Command;

class CheckWorkload extends Command
{
    protected $signature = 'workload:check';

    protected $description = 'Recalculate the burnout-risk flag of every active employee';

    public function handle(WorkloadService $workload): int
    {
        $count = $workload->recalculateAll();

        $this->info("Workload checked for {$count} employee(s).");

        return self::SUCCESS;
    }
}