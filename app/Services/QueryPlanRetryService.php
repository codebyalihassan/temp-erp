<?php

namespace App\Services;

use App\ProjectCalculation;

class QueryPlanRetryService
{
    /**
     * Same behaviour as QueryPlanController::update (manual Retry button).
     */
    public function retry(ProjectCalculation $project): void
    {
        $project->in_xml_fail_count = 0;
        $project->status = 0;
        $project->active = 1;
        $project->retry_start_time = now();
        $project->save();

        $dynamicurl = check_ip();
        $name = urlencode((string) $project->xml_file_name);
        $timezone = urlencode((string) ($project->timezone ?? ''));
        $type = (int) $project->processing_type;

        // Same hit as the first send. retry.php does not re-queue a job that Imp never started.
        if ($type === 1 || $type === 291) {
            $url = $dynamicurl . '/dynamic_xml/create_file2.php?name=' . $name . '&timezone=' . $timezone;
        } else {
            $url = $dynamicurl . '/uploader/xmltemplate2.php?name=' . $name;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_exec($ch);
        curl_close($ch);
    }
}
