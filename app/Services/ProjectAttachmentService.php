<?php

namespace App\Services;

use App\Models\QueryDetailAttachment;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProjectAttachmentService
{
    public function getByDetailId(int $detailId): array
    {
        return QueryDetailAttachment::where('query_detail_id', $detailId)
            ->orderBy('id')
            ->get()
            ->map(fn ($attachment) => $this->formatAttachment($attachment))
            ->values()
            ->all();
    }

    public function getByDraftToken(string $draftToken): array
    {
        return QueryDetailAttachment::where('draft_token', $draftToken)
            ->whereNull('query_detail_id')
            ->orderBy('id')
            ->get()
            ->map(fn ($attachment) => $this->formatAttachment($attachment))
            ->values()
            ->all();
    }

    public function saveForDetail(int $detailId, $attachments): array
    {
        UsCustomerOrderLatestDetails::findOrFail($detailId);

        return $this->syncRows($attachments, [
            'query_detail_id' => $detailId,
            'draft_token' => null,
        ]);
    }

    public function saveForDraft(string $draftToken, $attachments): array
    {
        return $this->syncRows($attachments, [
            'query_detail_id' => null,
            'draft_token' => $draftToken,
        ]);
    }

    public function persistForDetail(int $detailId, $attachments = null, ?string $draftToken = null): void
    {
        if ($draftToken) {
            QueryDetailAttachment::where('draft_token', $draftToken)
                ->whereNull('query_detail_id')
                ->update([
                    'query_detail_id' => $detailId,
                    'draft_token' => null,
                ]);
        }

        if ($attachments !== null && $attachments !== '' && $attachments !== '[]') {
            $this->saveForDetail($detailId, $attachments);
        }
    }

    public function assignDraftToDetail(string $draftToken, int $detailId): void
    {
        QueryDetailAttachment::where('draft_token', $draftToken)
            ->whereNull('query_detail_id')
            ->update([
                'query_detail_id' => $detailId,
                'draft_token' => null,
            ]);
    }

    public function getSnapshotForQuery(int $queryId): array
    {
        $order = UsCustomerOrderLastest::find($queryId);
        if (!$order || empty($order->pricing_attachment_snapshot)) {
            return [];
        }

        $snapshot = json_decode($order->pricing_attachment_snapshot, true);

        return is_array($snapshot) ? $snapshot : [];
    }

    public function getNewAttachmentIdsForDetail(int $queryId, int $detailId): array
    {
        $snapshot = $this->getSnapshotForQuery($queryId);
        $baselineIds = array_map('intval', $snapshot[(string) $detailId] ?? $snapshot[$detailId] ?? []);
        $currentIds = QueryDetailAttachment::where('query_detail_id', $detailId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_diff($currentIds, $baselineIds));
    }

    public function getUnviewedNewAttachmentIds(int $queryId, array $viewedIds): array
    {
        $viewedIds = array_map('intval', $viewedIds);
        $unviewed = [];

        $detailIds = UsCustomerOrderLatestDetails::where('us_customer_order_id', $queryId)->pluck('id');
        foreach ($detailIds as $detailId) {
            $newIds = $this->getNewAttachmentIdsForDetail($queryId, (int) $detailId);
            foreach ($newIds as $newId) {
                if (!in_array((int) $newId, $viewedIds, true)) {
                    $unviewed[] = (int) $newId;
                }
            }
        }

        return array_values(array_unique($unviewed));
    }

    public function refreshPricingSnapshot(int $queryId): void
    {
        $order = UsCustomerOrderLastest::find($queryId);
        if (!$order) {
            return;
        }

        $snapshot = [];
        $detailIds = UsCustomerOrderLatestDetails::where('us_customer_order_id', $queryId)->pluck('id');
        foreach ($detailIds as $detailId) {
            $snapshot[(string) $detailId] = QueryDetailAttachment::where('query_detail_id', $detailId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $order->pricing_attachment_snapshot = json_encode($snapshot);
        $order->save();
    }

    public function validatePricingAttachmentViews(int $queryId, array $viewedIds): ?string
    {
        $unviewed = $this->getUnviewedNewAttachmentIds($queryId, $viewedIds);
        if (empty($unviewed)) {
            return null;
        }

        return 'Please view all newly added project attachment(s) before submitting the quote.';
    }

    public function normalizeAttachments($raw): array
    {
        if (empty($raw)) {
            return [];
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return [];
            }
            $raw = $decoded;
        }

        if (!is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $item) {
            if (is_string($item) && filter_var($item, FILTER_VALIDATE_URL)) {
                $normalized[] = $this->buildAttachmentFromUrl($item);
                continue;
            }

            if (!is_array($item) || empty($item['url'])) {
                continue;
            }

            $normalized[] = [
                'id' => $item['id'] ?? null,
                'url' => (string) $item['url'],
                'name' => (string) ($item['name'] ?? basename(parse_url($item['url'], PHP_URL_PATH) ?: 'attachment')),
                'type' => (string) ($item['type'] ?? $item['file_type'] ?? $this->detectTypeFromName($item['name'] ?? $item['url'])),
                'mime' => (string) ($item['mime'] ?? ''),
                'uploaded_at' => (string) ($item['uploaded_at'] ?? now()->toDateTimeString()),
            ];
        }

        return array_values($normalized);
    }

    protected function syncRows($attachments, array $scope): array
    {
        $normalized = $this->normalizeAttachments($attachments);
        $userId = Auth::id();

        return DB::transaction(function () use ($normalized, $scope, $userId) {
            $query = QueryDetailAttachment::query();

            if (!empty($scope['query_detail_id'])) {
                $query->where('query_detail_id', $scope['query_detail_id']);
            } elseif (!empty($scope['draft_token'])) {
                $query->where('draft_token', $scope['draft_token'])->whereNull('query_detail_id');
            }

            $existing = $query->get();
            $incomingUrls = collect($normalized)->pluck('url')->filter()->all();

            foreach ($existing as $row) {
                if (!in_array($row->url, $incomingUrls, true)) {
                    $row->delete();
                }
            }

            $saved = [];
            foreach ($normalized as $attachment) {
                $lookup = QueryDetailAttachment::query()
                    ->when(!empty($scope['query_detail_id']), function ($q) use ($scope) {
                        $q->where('query_detail_id', $scope['query_detail_id']);
                    })
                    ->when(!empty($scope['draft_token']), function ($q) use ($scope) {
                        $q->where('draft_token', $scope['draft_token'])->whereNull('query_detail_id');
                    })
                    ->where('url', $attachment['url'])
                    ->first();

                if ($lookup) {
                    $lookup->fill([
                        'name' => $attachment['name'],
                        'file_type' => $attachment['type'],
                        'mime' => $attachment['mime'],
                    ]);
                    $lookup->save();
                    $saved[] = $this->formatAttachment($lookup);
                    continue;
                }

                $row = QueryDetailAttachment::create([
                    'query_detail_id' => $scope['query_detail_id'],
                    'draft_token' => $scope['draft_token'],
                    'url' => $attachment['url'],
                    'name' => $attachment['name'],
                    'file_type' => $attachment['type'],
                    'mime' => $attachment['mime'],
                    'created_by' => $userId,
                ]);

                $saved[] = $this->formatAttachment($row);
            }

            return [
                'status' => 'success',
                'message' => 'Attachments saved successfully.',
                'attachments' => $saved,
            ];
        });
    }

    protected function formatAttachment(QueryDetailAttachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'url' => $attachment->url,
            'name' => $attachment->name,
            'type' => $attachment->file_type,
            'mime' => $attachment->mime,
            'uploaded_at' => optional($attachment->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    protected function buildAttachmentFromUrl(string $url): array
    {
        $name = basename(parse_url($url, PHP_URL_PATH) ?: 'attachment');

        return [
            'url' => $url,
            'name' => $name,
            'type' => $this->detectTypeFromName($name),
            'mime' => '',
            'uploaded_at' => now()->toDateTimeString(),
        ];
    }

    protected function detectTypeFromName(string $value): string
    {
        $extension = strtolower(pathinfo($value, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true)) {
            return 'image';
        }

        if ($extension === 'pdf') {
            return 'pdf';
        }

        if (in_array($extension, ['mp4', 'webm', 'mov', 'avi', 'mkv', 'm4v'], true)) {
            return 'video';
        }

        return 'file';
    }
}
