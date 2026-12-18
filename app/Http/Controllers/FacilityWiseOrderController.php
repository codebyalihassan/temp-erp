<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FacilityWiseOrderController extends Controller
{
    private function userFacilityMap(): array
    {
        return [
            // user_id => [facility_id, ...]
             16 => [2],
             89 => [1,2,3,4,5,6,7],
        ];
    }

    private function getStaticFacilityIdsForUser(?int $userId): array
    {
        if (!$userId) {
            return [];
        }

        $map = $this->userFacilityMap();
        $facilityIds = $map[$userId] ?? [];

        return array_values(array_unique(array_map('intval', (array) $facilityIds)));
    }

    private function applyProductionStageFilter($query, string $productionStage): void
    {
        if ($productionStage === '') {
            return;
        }

        // Backward compatibility: older rows may not have stage saved yet.
        if ($productionStage === 'Printing') {
            $query->where(function ($q) {
                $q->where('production_stage', 'Printing')
                    ->orWhereNull('production_stage')
                    ->orWhere('production_stage', '');
            });
            return;
        }

        $query->where('production_stage', $productionStage);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasRole('admin');
        $staticFacilityIds = $this->getStaticFacilityIdsForUser((int) optional($user)->id);

        if ($isAdmin) {
            $facilities = Facility::query()
                ->where('is_active', 1)
                ->orderBy('region')
                ->orderBy('sort_order')
                ->get();
        } else {
            $facilities = Facility::query()
                ->where('is_active', 1)
                ->whereIn('id', $staticFacilityIds)
                ->orderBy('region')
                ->orderBy('sort_order')

                ->get();
        }

        $facilityId = (int) $request->query('facility_id', 0);
        $finalStatus = (int) $request->query('final_status', -1);
        $productionStage = trim((string) $request->query('production_stage', ''));

        return view('vendor.voyager.facility-wise-orders.index', compact(
            'facilities',
            'facilityId',
            'finalStatus',
            'productionStage'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasRole('admin');
        $staticFacilityIds = $this->getStaticFacilityIdsForUser((int) optional($user)->id);
        $facilityId = (int) $request->input('facility_id', 0);
        $finalStatus = (int) $request->input('final_status', -1);
        $productionStage = trim((string) $request->input('production_stage', ''));

        $baseQuery = UsCustomerOrder::query()
            ->with([
                'customer:id,company_name',
                'sale_represent:id,name',
                'facility:id,name,region',
                'queryDetail:id,order_no,type',
            ])
            ->where('type', 5)
            ->where('new_status', 3)
            ->where('final_status','<', 1)
            ->whereNotNull('facility_id');

        if (!$isAdmin) {
            if (empty($staticFacilityIds)) {
                $baseQuery->whereRaw('1 = 0');
            } else {
                $baseQuery->whereIn('facility_id', $staticFacilityIds);
            }
        }

        $ordersQuery = clone $baseQuery;

        if ($facilityId > 0) {
            $ordersQuery->where('facility_id', $facilityId);
        }




        if ($finalStatus >= 0) {
            $ordersQuery->where('final_status', $finalStatus);
        }

        if ($finalStatus === 0) {
            $this->applyProductionStageFilter($ordersQuery, $productionStage);
        }

        $orders = $ordersQuery
            ->where('final_status','!=',3)
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->get()
            // ->paginate(50)
            // ->appends($request->query())
            ;
        $totalFilteredOrders = (int) $orders->count();

        $html = view('vendor.voyager.facility-wise-orders.table', compact('orders'))->render();

        $statusCountsQuery = UsCustomerOrder::query()
            ->where('type', 5)
            ->whereNotNull('facility_id');
        $statusCountsQuery->where('final_status','!=',3);

        if (!$isAdmin) {
            if (empty($staticFacilityIds)) {
                $statusCountsQuery->whereRaw('1 = 0');
            } else {
                $statusCountsQuery->whereIn('facility_id', $staticFacilityIds);
            }
        }

        if ($facilityId > 0) {
            $statusCountsQuery->where('facility_id', $facilityId);
        }

        $statusCounts = $statusCountsQuery
            ->selectRaw('final_status, COUNT(*) as total')
            ->groupBy('final_status')
            ->pluck('total', 'final_status')
            ->toArray();

        $statusCounts[-1] = array_sum($statusCounts);

        $facilityCountsQuery = UsCustomerOrder::query()
            ->where('type', 5)
            ->whereNotNull('facility_id');
        $facilityCountsQuery->where('final_status','!=',3);


        if (!$isAdmin) {
            if (empty($staticFacilityIds)) {
                $facilityCountsQuery->whereRaw('1 = 0');
            } else {
                $facilityCountsQuery->whereIn('facility_id', $staticFacilityIds);
            }
        }

        $facilityCounts = $facilityCountsQuery
            ->selectRaw('facility_id, COUNT(*) as total')
            ->groupBy('facility_id')
            ->pluck('total', 'facility_id')
            ->toArray();

        $facilityCounts[0] = array_sum($facilityCounts);

        $stageCounts = [];
        if ($finalStatus === 0) {
            $stageBaseQuery = UsCustomerOrder::query()
                ->where('type', 5)
                ->whereNotNull('facility_id');

            if (!$isAdmin) {
                if (empty($staticFacilityIds)) {
                    $stageBaseQuery->whereRaw('1 = 0');
                } else {
                    $stageBaseQuery->whereIn('facility_id', $staticFacilityIds);
                }
            }

            if ($facilityId > 0) {
                $stageBaseQuery->where('facility_id', $facilityId);
            }

            $stageBaseQuery->where('final_status', 0);

            $stageCounts = (clone $stageBaseQuery)
                ->selectRaw('production_stage, COUNT(*) as total')
                ->whereNotNull('production_stage')
                ->where('production_stage', '!=', '')
                ->groupBy('production_stage')
                ->pluck('total', 'production_stage')
                ->toArray();

            $emptyPrintingCount = (clone $stageBaseQuery)
                ->where(function ($q) {
                    $q->whereNull('production_stage')
                        ->orWhere('production_stage', '');
                })
                ->count();

            $stageCounts['Printing'] = (int) ($stageCounts['Printing'] ?? 0) + (int) $emptyPrintingCount;

            $stageCounts['all'] = $totalFilteredOrders;
        }

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'status_counts' => $statusCounts,
            'facility_counts' => $facilityCounts,
            'stage_counts' => $stageCounts,
        ]);
    }

    public function update(Request $request,$order_id)
    {
//        dd($request->all(),$order_id);
        $validated = $request->validate([
            'production_stage' => 'required|string|max:255',
        ]);
        $order=UsCustomerOrder::find($order_id);

        $allowedStages = $order->productionStageOptions();
        $stage = trim($validated['production_stage']);

        if (!in_array($stage, $allowedStages, true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid production stage for this order type.',
            ], 422);
        }

        $order->production_stage = $stage;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Production stage updated successfully.',
            'production_stage' => $order->production_stage,
        ]);
    }
}

