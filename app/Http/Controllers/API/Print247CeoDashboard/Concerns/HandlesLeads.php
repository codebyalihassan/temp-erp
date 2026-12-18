<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\ExhibitionDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

trait HandlesLeads
{
    public function leads(Request $request): JsonResponse
    {
        $query = ExhibitionDetail::query();

        $filtered = $this->applyListFilters(
            $query,
            $request,
            'created_at',
            false,
            'assign_id',
            'updated_at',
            null,
            '-created_at'
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        if ($request->filled('status')) {
            $filtered->where('status', $request->input('status'));
        }

        if ($request->filled('source') && Schema::hasColumn('exhibition_details', 'source')) {
            $filtered->where('source', $request->input('source'));
        }
        if ($request->filled('channel') && Schema::hasColumn('exhibition_details', 'channel')) {
            $filtered->where('channel', $request->input('channel'));
        }

        $result = $this->paginateCollection($filtered, $request);

        $data = $result['items']->map(function (ExhibitionDetail $lead) {
            $statusLabel = optional($lead->status_name)->name ?? (string) ($lead->status ?? 'unknown');
            $source = $this->resolveLeadSource($lead);
            $channel = $this->resolveLeadChannel($lead, $source);

            return [
                'id' => (int) $lead->id,
                'zoho_id' => isset($lead->zoho_id) && $lead->zoho_id ? (string) $lead->zoho_id : null,
                'created_at' => $this->toUtcIso($lead->created_at),
                'owner_rep_id' => $lead->assign_id ? (int) $lead->assign_id : null,
                'assigned_at' => $this->toUtcIso($lead->assigned_at ?? $lead->updated_at),
                'source' => $source,
                'channel' => $channel,
                'utm_source' => $lead->utm_source ?? null,
                'utm_campaign' => $lead->utm_campaign ?? null,
                'ad_campaign_id' => $lead->ad_campaign_id ?? null,
                'status' => $statusLabel,
                'status_group' => $this->mapLeadStatusGroup($lead->status),
                'status_changed_at' => $this->toUtcIso($lead->status_changed_at ?? null),
                'first_contact_at' => $this->toUtcIso($lead->first_contact_at ?? null),
                'first_contact_channel' => $lead->first_contact_channel ?? null,
                'customer_id' => isset($lead->customer_id) && $lead->customer_id ? (int) $lead->customer_id : null,
                'converted_at' => $this->toUtcIso($lead->converted_at ?? null),
                'lost_reason' => $lead->lost_reason ?? null,
                'estimated_value' => isset($lead->estimated_value) ? $this->money($lead->estimated_value) : null,
                'currency' => $this->currency(),
            ];
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }

    protected function resolveLeadSource(ExhibitionDetail $lead): string
    {
        if (!empty($lead->source)) {
            return (string) $lead->source;
        }

        $pid = (int) ($lead->p_id ?? 0);
        if (in_array($pid, [43, 44, 45, 46], true)) {
            return 'Website quote form';
        }
        if ($pid === 37) {
            return 'Website Lead';
        }

        return optional($lead->head)->name ?? 'Portal / Exhibition';
    }

    protected function resolveLeadChannel(ExhibitionDetail $lead, string $source): string
    {
        if (!empty($lead->channel)) {
            return (string) $lead->channel;
        }

        $s = strtolower($source);
        if (strpos($s, 'trade') !== false || strpos($s, 'exhibition') !== false || strpos($s, 'champs') !== false) {
            return 'trade_show';
        }
        if (strpos($s, 'website') !== false || strpos($s, 'quote form') !== false) {
            return 'organic';
        }

        return 'unknown';
    }
}
