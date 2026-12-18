<?php

namespace App\Http\Controllers;

use App\Models\WorkOrderChase;
use App\Services\WorkOrderTrackerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class WorkOrderTrackerController extends Controller
{
    public function index(Request $request, WorkOrderTrackerService $service)
    {
        $this->authorizeAccess();

        $status = $request->get('status', 'active');
        $tab = $request->get('tab', 'to_be_shipped');
        if (!in_array($tab, ['to_be_shipped', 'late'], true)) {
            $tab = 'to_be_shipped';
        }

        $minJobDate = WorkOrderTrackerService::MIN_JOB_DATE;

        $query = WorkOrderChase::query()
            ->with(['order.customer', 'order.facility', 'order.inv_detail', 'order.queryDetail', 'logs' => function ($q) {
                $q->limit(5);
            }])
            ->whereHas('order', function ($q) use ($minJobDate, $service) {
                $q->whereDate('job_date', '>=', $minJobDate)
                    ->where(function ($oq) {
                        $oq->whereNull('production_not_ship')->orWhere('production_not_ship', 0);
                    })
                    ->where(function ($oq) {
                        $oq->whereNull('on_hold')->orWhere('on_hold', 0);
                    })
                    ->whereHas('customer', function ($cq) use ($service) {
                        $service->applyExcludedCustomerFilter($cq);
                    });
            })
            ->orderByRaw("FIELD(status, 'escalated', 'open', 'reason_hold', 'closed')")
            ->orderBy('next_ask_at');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'closed') {
            $query->where('status', WorkOrderChase::STATUS_CLOSED);
        } elseif (in_array($status, [
            WorkOrderChase::STATUS_OPEN,
            WorkOrderChase::STATUS_REASON_HOLD,
            WorkOrderChase::STATUS_ESCALATED,
        ], true)) {
            $query->where('status', $status);
        }

        $all = $query->get();

        $tabCounts = [
            'to_be_shipped' => 0,
            'late' => 0,
        ];

        $filtered = $all->filter(function (WorkOrderChase $chase) use ($service, $tab, &$tabCounts) {
            $order = $chase->order;
            $isLate = $service->isLateOrder($order, $chase);
            $isToBeShipped = $service->isToBeShippedOrder($order, $chase);

            if ($isLate) {
                $tabCounts['late']++;
            } elseif ($isToBeShipped) {
                $tabCounts['to_be_shipped']++;
            }

            if ($tab === 'late') {
                return $isLate;
            }

            return $isToBeShipped;
        })->values();

        $perPage = 50;
        $page = max(1, (int) $request->get('page', 1));
        $chases = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('vendor.voyager.work-order-chases.browse', compact(
            'chases',
            'status',
            'tab',
            'tabCounts',
            'service'
        ));
    }

    public function setReason(Request $request, $id, WorkOrderTrackerService $service)
    {
        $this->authorizeAccess();
        $chase = WorkOrderChase::with('order')->findOrFail($id);

        $request->validate([
            'note' => 'required|string|min:3|max:1000',
        ]);

        if ($chase->status === WorkOrderChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        $chase = $service->setReason($chase, trim($request->note), Auth::user());

        return response()->json([
            'status' => 'success',
            'message' => 'Reason saved',
            'chase' => $this->chasePayload($chase, $service),
        ]);
    }

    public function setExpectedShip(Request $request, $id, WorkOrderTrackerService $service)
    {
        $this->authorizeAccess();
        $chase = WorkOrderChase::with('order')->findOrFail($id);

        $request->validate([
            'expected_ship_date' => 'required|date|after_or_equal:today',
            'note' => 'required|string|min:3|max:1000',
        ]);

        if ($chase->status === WorkOrderChase::STATUS_CLOSED) {
            return response()->json(['status' => 'error', 'message' => 'Chase is already closed'], 422);
        }

        try {
            $shipDate = Carbon::parse($request->expected_ship_date)->startOfDay();
            $chase = $service->setExpectedShipDate(
                $chase,
                $shipDate,
                trim($request->note),
                Auth::user()
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Expected ship date saved. Daily chase paused until ' . $shipDate->toDateString(),
            'chase' => $this->chasePayload($chase, $service),
        ]);
    }

    public function markProductionNotShip(Request $request, $id, WorkOrderTrackerService $service)
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Use Complete Orders → Produced – No Shipment request. Logistics must approve from Pending Approvals.',
        ], 422);
    }

    /**
     * Only admin or logistics roles can view / update.
     */
    protected function authorizeAccess(): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        if (
            $user->hasRole('admin')
            || $user->hasRole('logistic')
            || $user->hasRole('logistics_print247')
            || $user->hasRole('logistic-manager')
            || $user->hasRole('logistic-print247')
        ) {
            return;
        }

        abort(403, 'Only admin or logistics can access Work Order Tracker');
    }

    protected function chasePayload(WorkOrderChase $chase, WorkOrderTrackerService $service): array
    {
        return [
            'id' => $chase->id,
            'status' => $chase->status,
            'delay_reason' => $chase->delay_reason,
            'expected_ship_date' => optional($chase->expected_ship_date)->toDateString(),
            'next_ask_at' => optional($chase->next_ask_at)->toDateString(),
            'unanswered_chase_count' => $chase->unanswered_chase_count,
            'product_kind' => $chase->product_kind,
            'kind_label' => $service->kindLabel($chase->product_kind),
            'threshold_days' => $chase->threshold_days,
        ];
    }
}
