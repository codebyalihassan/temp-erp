<?php

namespace App\Console\Commands;

use App\Services\WorkOrderTrackerService;
use Illuminate\Console\Command;

class WorkOrderTrackerDaily extends Command
{
    protected $signature = 'command:work-order-tracker-daily';

    protected $description = 'Run work order tracker daily (sync packing-list chase + Cliq report)';

    public function handle(WorkOrderTrackerService $service): int
    {
        if ($service->isTexasWeekend()) {
            $this->warn('Work order tracker skipped: Saturday/Sunday holiday (Texas).');

            return 0;
        }

        $result = $service->runDailyChase();

        $this->info(sprintf(
            'Work order tracker done. synced=%d notified=%d escalated=%d closed=%d reports=%d',
            $result['synced'],
            $result['notified'],
            $result['escalated'],
            $result['closed'],
            $result['reports'] ?? 0
        ));

        return 0;
    }
}
