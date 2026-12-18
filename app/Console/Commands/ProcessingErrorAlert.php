<?php

namespace App\Console\Commands;

use App\Models\UsCustomerOrderLastest;
use App\ProjectCalculation;
use App\Services\QueryPlanRetryService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessingErrorAlert extends Command
{
    protected $signature = 'command:processing-error-alert';

    protected $description = 'Auto-retry stuck query plans and alert on Cliq';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $retryService = app(QueryPlanRetryService::class);
        $now = now();

        $lastFinished = ProjectCalculation::whereNotNull('finish_time')
            ->orderBy('finish_time', 'desc')
            ->first();

        if (!$lastFinished) {
            \Log::info('No project records with finish_time.');
            return Command::SUCCESS;
        }

        $fiveHoursAgo = $now->copy()->subHours(5);
        $queryIds = ProjectCalculation::where('created_at', '>=', $fiveHoursAgo)
            ->distinct()
            ->orderBy('query_id')
            ->pluck('query_id');

        foreach ($queryIds as $queryId) {
            $queryId = (int) $queryId;
            $checkquerystatus=UsCustomerOrderLastest::find($queryId);
            if($checkquerystatus->status_order==1) {

                $this->tryAutoReprocessZeroFiles($queryId, $lastFinished, $retryService, $now);
                $this->tryAutoRetryPartial($queryId, $retryService, $now);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Query created 10+ min ago, no file finished (status 5), but a later query_id already finished after this query started.
     */
    private function tryAutoReprocessZeroFiles(
        int $queryId,
        ProjectCalculation $lastFinished,
        QueryPlanRetryService $retryService,
        Carbon $now
    ): void {
        $minCreated = ProjectCalculation::where('query_id', $queryId)->min('created_at');
        if (!$minCreated) {
            return;
        }

        $doneCount = ProjectCalculation::where('query_id', $queryId)->where('status', 5)->count();
        if ($doneCount !== 0) {
            return;
        }

        if (Carbon::parse($minCreated)->diffInMinutes($now) < 10) {
            return;
        }

        if ($lastFinished->query_id <= $queryId) {
            return;
        }

        if (!Carbon::parse($lastFinished->finish_time)->gt(Carbon::parse($minCreated))) {
            return;
        }

        $stuckPlans = ProjectCalculation::where('query_id', $queryId)
            ->whereNull('xml_text')
            ->where('active', 1)
            ->orderBy('id')
            ->get();

        foreach ($stuckPlans as $plan) {
            if ((int) $plan->machine_id === 29 || !$this->canAutoRetry($plan)) {
                continue;
            }
            $retryService->retry($plan);
            $this->notifyCliq(
                'Auto reprocess (queue): a later query finished while query_id ' . $queryId . ' had no output yet. '
                . 'Retried plan id ' . $plan->id . ' (same as Retry button). '
                . 'Last finished query_id=' . $lastFinished->query_id . ' at ' . $lastFinished->finish_time
            );
        }
    }

    /**
     * At least one file complete; any number of pending; last completed file in this query was 5+ minutes ago.
     */
    private function tryAutoRetryPartial(int $queryId, QueryPlanRetryService $retryService, Carbon $now): void
    {
        $total = ProjectCalculation::where('query_id', $queryId)->count();
        if ($total === 0) {
            return;
        }

        $done = ProjectCalculation::where('query_id', $queryId)->where('status', 5)->count();
        $pending = $total - $done;

        if ($done < 1 || $pending < 1) {
            return;
        }

        $maxFinish = ProjectCalculation::where('query_id', $queryId)->where('status', 5)->max('finish_time');
        if (!$maxFinish || Carbon::parse($maxFinish)->diffInMinutes($now) < 5) {
            return;
        }

        $pendingProjects = ProjectCalculation::where('query_id', $queryId)
            ->where('status', '!=', 5)
            ->where('active', 1)
            ->orderBy('id')
            ->get();

        foreach ($pendingProjects as $project) {
            if ((int) $project->machine_id === 29 || !$this->canAutoRetry($project)) {
                continue;
            }
            $retryService->retry($project);
            $this->notifyCliq(
                'Auto retry (partial): query_id ' . $queryId . ' has ' . $pending . ' plan(s) left; '
                . 'last finish in query was ' . $maxFinish . '. Retried plan id ' . $project->id . ' (same as Retry button).'
            );
        }
    }

    private function canAutoRetry(ProjectCalculation $project): bool
    {
        if (!$project->retry_start_time) {
            return true;
        }

        return Carbon::parse($project->retry_start_time)->diffInMinutes(now()) >= 5;
    }

    private function notifyCliq(string $message): void
    {
        zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
    }
}
