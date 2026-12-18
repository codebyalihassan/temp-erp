<?php

namespace App\Services;

use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * When a ColorWing-synced packing list ships on Print247, mark the matching
 * ColorWing portal palletization as Ship.
 */
class ColorwingPackingListShipNotifyService
{
    /**
     * Which of the given packing list IDs are already shipped
     * (tracking linked or customer pickup / truck).
     *
     * @param  array<int,int>  $packingListIds
     * @return array<int,int>
     */
    public function shippedIdsAmong(array $packingListIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $packingListIds))));
        if ($ids === []) {
            return [];
        }

        return $this->shippedColorwingQuery()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * All ColorWing-synced packing lists that already look shipped.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\UsOrderPackingList>
     */
    public function allShippedColorwingPackingLists(int $limit = 0)
    {
        $query = $this->shippedColorwingQuery()->orderBy('id');
        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    private function shippedColorwingQuery()
    {
        return UsOrderPackingList::query()
            ->where('special_requirement', 'like', '%Synced from ColorWing%')
            ->where(function ($q) {
                $q->whereIn('customer_pickup', [1, 2])
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('us_shipment_tracking as st')
                            ->whereColumn('st.packing_id', 'us_order_packing_lists.id')
                            ->whereNotNull('st.tracking_number')
                            ->where('st.tracking_number', '!=', '')
                            ->where('st.tracking_number', '!=', '0');
                    });

                if (UsShipmentTracking::pivotReady()) {
                    $q->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('us_shipment_tracking_packing_lists as ustpl')
                            ->join('us_shipment_tracking as st', 'st.id', '=', 'ustpl.us_shipment_tracking_id')
                            ->whereColumn('ustpl.packing_list_id', 'us_order_packing_lists.id')
                            ->whereNotNull('st.tracking_number')
                            ->where('st.tracking_number', '!=', '')
                            ->where('st.tracking_number', '!=', '0');
                    });
                }
            });
    }

    /**
     * @return array{ok:bool,skipped?:bool,message?:string}
     */
    public function notifyShipped(UsOrderPackingList $packingList): array
    {
        $special = (string) ($packingList->special_requirement ?? '');
        if ($special === '' || stripos($special, 'Synced from ColorWing') === false) {
            return ['ok' => true, 'skipped' => true, 'message' => 'Not a ColorWing packing list'];
        }

        $base = rtrim((string) config('colorwing_order_price.portal_api', 'https://portal.colorwing.com/api'), '/');
        $token = (string) config('colorwing_order_price.token', '');
        if ($base === '' || $token === '') {
            return ['ok' => false, 'message' => 'Missing portal_api or token config'];
        }

        $url = $base . '/palletizations/mark-shipped';

        try {
            $response = Http::timeout(20)
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->post($url, [
                    'print247_packing_list_id' => (int) $packingList->id,
                    'packing_ref' => $packingList->packing_ref ?? null,
                ]);

            if (!$response->successful()) {
                Log::warning('ColorWing mark-shipped failed', [
                    'packing_list_id' => $packingList->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'ok' => false,
                    'message' => 'HTTP ' . $response->status() . ': ' . $response->body(),
                ];
            }

            return [
                'ok' => true,
                'message' => $response->json('message') ?? 'ok',
            ];
        } catch (\Throwable $e) {
            Log::error('ColorWing mark-shipped exception: ' . $e->getMessage(), [
                'packing_list_id' => $packingList->id,
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param  array<int,int>  $packingListIds
     */
    public function notifyShippedForIds(array $packingListIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $packingListIds))));
        if ($ids === []) {
            return;
        }

        $lists = UsOrderPackingList::whereIn('id', $ids)->get();
        foreach ($lists as $list) {
            $this->notifyShipped($list);
        }
    }
}
