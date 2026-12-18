<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\UsCustomerOrder;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\UpsShipmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
/**
 * Public (signed-link) page: customer-wise orders that are in production
 * and not yet delivered.
 *
 * In production  = us_customer_order.new_status = 3
 * Not delivered  = is_delivered != 1 and not every packing list is delivered
 *                  (decided live from packing lists + shipment tracking)
 */
class CustomerProductionOrdersController extends Controller
{
    /** Only orders sent to production on/after this date are listed (January 2026 onwards). */
    private const SHOW_FROM_DATE = '2026-01-01';

    /** customer_id => number of days the displayed production date is moved forward (next day = 1). */
    private const PRODUCTION_DATE_SHIFT_DAYS = [
        2251 => 1,
    ];

    /**
     * Static non-working days (Y-m-d => name). Skipped, together with Saturday/Sunday,
     * when the expected delivery date is calculated. Add more dates here.
     */
    private const STATIC_HOLIDAYS = [
        '2026-11-27' => 'Thanksgiving',
    ];

    /**
     * Same as getDeliveryDateFromShipmentService() but also skips STATIC_HOLIDAYS.
     */
    private function addBusinessDays(Carbon $start, int $businessDays): Carbon
    {
        $date = $start->copy();
        $added = 0;
        while ($added < $businessDays) {
            $date->addDay();
            if ($date->isWeekday() && !isset(self::STATIC_HOLIDAYS[$date->format('Y-m-d')])) {
                $added++;
            }
        }

        return $date;
    }

    /**
     * Working days from $from to $to, both inclusive, skipping Saturday/Sunday
     * (and STATIC_HOLIDAYS only when $skipHolidays is true). Production date counts as day 1.
     */
    private function countBusinessDays(Carbon $from, Carbon $to, bool $skipHolidays = false): int
    {
        $date = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();
        $count = 0;
        while ($date->lte($end)) {
            if ($date->isWeekday() && !($skipHolidays && isset(self::STATIC_HOLIDAYS[$date->format('Y-m-d')]))) {
                $count++;
            }
            $date->addDay();
        }

        return $count;
    }

    public function show(Request $request, $customer)
    {
        $customerModel = Customer::withoutGlobalScopes()->find((int) $customer);
        abort_if(!$customerModel, 404);

        $with = [
            'order_takingDetail',
            'queryDetail.usOrderdelImg',
            'usOrderImg',
            'sku_name_all:id,order_id,name,qty',
            'facility',
            'invoice.querymain.project:id,project_no,project_name',
            'inv_detail' => function ($q) {
                $q->withoutGlobalScopes();
            },
        ];
        // The pivot is newer than the packing-list records. When it is missing,
        // eager-loading it would fail the whole report.
        if (Schema::hasTable('us_customer_order_packing_lists')) {
            $with[] = 'packingLists.us_shipment';
        }

        $orders = UsCustomerOrder::query()
            ->where('customer_id', $customerModel->id)
            ->where('new_status', 3)
            ->where('job_date', '>=', self::SHOW_FROM_DATE)
            ->where(function ($q) {
                $q->whereNull('is_delivered')->orWhere('is_delivered', '!=', 1);
            })
            // NOTE: final_status is NOT used to hide orders. The cron that maintains it
            // only looks at the last 70 days, so it goes stale. Delivery is decided
            // below from the live packing list / shipment data.
            ->with($with)
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->get();

        // A packing list is stored on the order in three places. The report used to
        // read only the pivot, so a list that was saved on the order JSON (or on
        // us_order_packing_list_orders) still showed the job as "In Production".
        $this->attachLinkedPackingLists($orders, (int) $customerModel->id);

        $today = Carbon::today();
        $services = UpsShipmentService::all()->keyBy('id');

        // Trackings linked only through the legacy `packing_id` column are NOT returned by
        // the pivot-based `us_shipment` relation, so a packing list with a tracking number
        // was wrongly shown as "Packing List Created". Merge them in here.
        $allPackingIds = $orders->flatMap(function ($o) {
            return $o->packingLists->pluck('id');
        })->unique()->values();
        $legacyShipmentsByPacking = $allPackingIds->isEmpty()
            ? collect()
            : UsShipmentTracking::whereIn('packing_id', $allPackingIds)->get()->groupBy('packing_id');
        $shipmentsOf = function ($packing) use ($legacyShipmentsByPacking) {
            return $packing->us_shipment
                ->merge($legacyShipmentsByPacking->get($packing->id, collect()))
                ->unique('id')
                ->values();
        };

        // ColorWing orders: job ticket (plan ref like P-0513) comes from the ColorWing portal.
        $jobTickets = $this->colorwingJobTickets(
            $orders->filter(function ($o) {
                return $this->facilityPrefix($o) === 'cw';
            })->pluck('id')->all()
        );

        $rows = $orders->map(function (UsCustomerOrder $order) use ($today, $services, $shipmentsOf, $jobTickets) {
            $queryDetail = $order->queryDetail;
            $image = ($queryDetail && $queryDetail->usOrderdelImg) ? $queryDetail->usOrderdelImg : $order->usOrderImg;

            $qty = null;
            if ($order->inv_detail && $order->inv_detail->unit_quantity !== null && $order->inv_detail->unit_quantity !== '') {
                $qty = (float) $order->inv_detail->unit_quantity;
            } elseif ($order->sku_name_all->isNotEmpty()) {
                $qty = (float) $order->sku_name_all->sum(function ($sku) {
                    return (float) preg_replace('/[^0-9.\-]/', '', (string) $sku->qty);
                });
            }

            $productionDate = $order->job_date ? Carbon::parse($order->job_date) : null;
            // Some customers see the production date shifted forward (customer_id => days).
            // Expected delivery and days-in-production are calculated from the shifted date.
            $shiftDays = self::PRODUCTION_DATE_SHIFT_DAYS[(int) $order->customer_id] ?? 0;
            if ($productionDate && $shiftDays > 0) {
                $productionDate->addDays($shiftDays);
            }

            // Expected delivery = production date + shipping service business days.
            // (us_customer_order.expected_delivery_date is NOT used: it is filled with
            // the quote/job date, not a real delivery date.)
            $upsServiceId = null;
            if ($order->inv_detail && !empty($order->inv_detail->json)) {
                $invJson = is_string($order->inv_detail->json) ? json_decode($order->inv_detail->json) : $order->inv_detail->json;
                $upsServiceId = $invJson->ups_service ?? null;
            }
            if (empty($upsServiceId)) {
                $upsServiceId = optional($order->order_takingDetail->first())->ups_service;
            }
            if (empty($upsServiceId) && $queryDetail) {
                $upsServiceId = $queryDetail->ups_service;
            }

            $expected = null;
            if ($productionDate && !empty($upsServiceId) && $services->has((int) $upsServiceId)) {
                try {
                    $days = (int) ($services->get((int) $upsServiceId)->days ?? 12);
                    // The production date itself counts as day 1 (if it is a working day),
                    // so start counting from the day before it.
                    $expected = $this->addBusinessDays($productionDate->copy()->subDay(), $days);
                } catch (\Throwable $e) {
                    $expected = null;
                }
            }
            if (!$expected && !empty($order->delivery_date)) {
                // set at the time the order was sent to production (same calculation)
                $expected = Carbon::parse($order->delivery_date);
            }

            $jobName = null;
            foreach ($order->order_takingDetail as $detail) {
                if (trim((string) $detail->job_name) !== '') {
                    $jobName = trim($detail->job_name);
                    break;
                }
            }
            $jobName = $jobName
                ?: (trim((string) optional($queryDetail)->job_name) ?: null)
                ?: (trim((string) optional($order->inv_detail)->heading) ?: null);

            $imagePath = optional($image)->name;

            // Packing lists / shipments (deliveries that have already gone out).
            // Shipment status: 0 = in transit, 1 = partially delivered (some packages
            // delivered, rest pending), 2 = dispute, 3 = delivered.
            $packingLists = $order->packingLists;

            // A packing list is delivered when manually marked delivered (3) or when all
            // its shipments are delivered (same rule as SyncDeliveredOrderStatus).
            $deliveredPackingCount = 0;
            $partialSignal = false;
            foreach ($packingLists as $packing) {
                $packShipments = $shipmentsOf($packing);
                $manual = (string) $packing->manual_delivery_status;
                $allShipmentsDelivered = $packShipments->isNotEmpty()
                    && $packShipments->every(function ($s) {
                        return (int) $s->status === 3;
                    });
                if ($manual === '3' || $allShipmentsDelivered) {
                    $deliveredPackingCount++;
                } elseif ($manual === '1' || $packShipments->contains(function ($s) {
                    return (int) $s->status === 1 || (int) $s->status === 3;
                })) {
                    $partialSignal = true;
                }
            }

            $allDelivered = $packingLists->isNotEmpty() && $deliveredPackingCount === $packingLists->count();
            if ($allDelivered) {
                return null; // fully delivered -> not part of this page
            }
            if ($deliveredPackingCount > 0) {
                $partialSignal = true;
            }

            $shipments = $packingLists
                ->flatMap(function ($packing) use ($shipmentsOf) {
                    return $shipmentsOf($packing);
                })
                ->unique('id')
                ->values()
                ->map(function ($shipment) {
                    $tracking = trim((string) $shipment->tracking_number);
                    $code = (int) $shipment->status;
                    $isDelivered = $code === 3;
                    $totalPkgs = (int) $shipment->no_of_packages;
                    $pendingPkgs = (int) $shipment->pending_pieces;

                    $note = null;
                    if ($code === 1) {
                        $note = ($totalPkgs > 0 && $pendingPkgs > 0 && $pendingPkgs < $totalPkgs)
                            ? ($totalPkgs - $pendingPkgs) . ' of ' . $totalPkgs . ' packages delivered'
                            : 'Some packages delivered';
                    } elseif ($code === 0 && $totalPkgs > 0) {
                        $note = $totalPkgs . ' ' . ($totalPkgs === 1 ? 'package' : 'packages') . ' in transit';
                    }

                    return [
                        'tracking' => $tracking,
                        'carrier' => $tracking !== '' ? trackCarrierLabel($tracking) : '',
                        'url' => $tracking !== '' ? trackCarrierUrl($tracking) : null,
                        'ship_date' => $shipment->ship_date ? Carbon::parse($shipment->ship_date) : null,
                        'delivered' => $isDelivered,
                        'partial' => $code === 1,
                        'note' => $note,
                        'delivery_date' => ($isDelivered && $shipment->delivery_date) ? Carbon::parse($shipment->delivery_date) : null,
                    ];
                });

            $hasTracking = $shipments->contains(function ($s) {
                return $s['tracking'] !== '';
            });

            if ($partialSignal) {
                $statusKey = 'partial';
                $statusLabel = 'Partially Delivered';
            } elseif ($hasTracking) {
                $statusKey = 'transit';
                $statusLabel = 'Shipped / In Transit';
            } elseif ($packingLists->isNotEmpty()) {
                $statusKey = 'packed';
                $statusLabel = 'Packing List Created';
            } else {
                $statusKey = 'production';
                $statusLabel = 'In Production';
            }

            return [
                'project_no' => trim((string) optional(optional(optional($order->invoice)->querymain)->project)->project_no) ?: 'No Project',
                'project_name' => trim((string) optional(optional(optional($order->invoice)->querymain)->project)->project_name),
                'order_ref' => $this->displayOrderNo($order),
                // ColorWing orders also show their job ticket number (plan ref from the portal).
                'job_ticket_ref' => $jobTickets[(string) $order->id]['plan_ref_no'] ?? null,
                'name' => $jobName ?: ('Order ' . $order->order_ref),
                'dimension' => $order->dimension_view,
                'qty' => $qty,
                'subcategory' => optional($image)->img_name ?: optional($image)->alt_name,
                'subcategory_image' => $imagePath ? asset('storage/' . str_replace(' ', '%20', ltrim($imagePath, '/'))) : null,
                'production_date' => $productionDate,
                // Working days in production (production date = day 1), excluding weekends and static holidays (Thanksgiving)
                'days_in_production' => $productionDate
                    ? $this->countBusinessDays($productionDate, $today, true)
                    : null,
                'expected_delivery' => $expected,
                'overdue' => $expected ? $expected->lt($today) : false,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'packing_lists' => $packingLists->map(function ($packing) {
                    // `date` is a varchar column; fall back to created_at if it is empty/invalid
                    $date = null;
                    foreach ([$packing->date, $packing->created_at] as $candidate) {
                        if (!empty($candidate)) {
                            try {
                                $date = Carbon::parse($candidate);
                                break;
                            } catch (\Throwable $e) {
                                $date = null;
                            }
                        }
                    }
                    return ['ref' => $packing->packing_ref, 'date' => $date];
                })->values(),
                'shipments' => $shipments,
                'on_hold' => (int) $order->on_hold === 1,
            ];
        })->filter()->values();

        return response()
            ->view('customer_production_orders', [
                'customer' => $customerModel,
                'rows' => $rows,
                'generatedAt' => Carbon::now(),
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    /**
     * Plan ref (e.g. P-0513) of each ColorWing order, read from the ColorWing portal.
     * Returns [erp order id => ['plan_ref_no' => ..., 'folding' => bool]]; empty when the portal is unreachable.
     */
    private function colorwingJobTickets(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        if ($orderIds === []) {
            return [];
        }

        $ids = implode(',', $orderIds);

        $cacheKey = 'cw-job-tickets:' . md5($ids);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        try {
            $response = Http::timeout(10)->get($this->portalApiUrl('erp-job-tickets'), [
                'ids' => $ids,
                'token' => $this->portalToken(),
            ]);
            $data = $response->successful() ? $response->json('data') : null;
        } catch (\Throwable $e) {
            report($e);
            $data = null;
        }

        $data = is_array($data) ? $data : [];
        if ($data !== []) {
            Cache::put($cacheKey, $data, 300); // failures / empty answers are not cached
        }

        return $data;
    }

    private function portalApiUrl(string $path): string
    {
        return 'https://portal.colorwing.com/api/' . ltrim($path, '/');
    }

    private function portalToken(): string
    {
        // Same shared secret the portal already uses to call the ERP (/api/colorwing/*).
        return (string) config('colorwing_order_price.token');
    }

    /**
     * Attach every packing list for these orders.
     *
     * Sources, merged by packing-list id:
     * - us_customer_order_packing_lists (already eager-loaded when that table exists)
     * - us_order_packing_list_orders
     * - us_order_packing_lists.order_id JSON, which is written on every save
     *   even when the link row was stored with a null packing_list_id
     */
    private function attachLinkedPackingLists($orders, $customerId)
    {
        $orderIds = [];
        foreach ($orders as $order) {
            $orderIds[(int) $order->id] = true;
        }
        if ($orderIds === []) {
            return;
        }

        $found = [];
        foreach ($orders as $order) {
            if (!$order->relationLoaded('packingLists')) {
                continue;
            }
            foreach ($order->packingLists as $packing) {
                $found[(int) $order->id][(int) $packing->id] = $packing;
            }
        }

        $customerLists = UsOrderPackingList::with('us_shipment')
            ->where('customer_id', $customerId)
            ->whereNotNull('order_id')
            ->get();

        foreach ($customerLists as $packing) {
            $linked = json_decode($packing->order_id, true);
            if (!is_array($linked)) {
                continue;
            }
            foreach ($linked as $orderId) {
                $orderId = (int) $orderId;
                if ($orderId === 0 || !isset($orderIds[$orderId])) {
                    continue;
                }
                $found[$orderId][(int) $packing->id] = $packing;
            }
        }

        if (Schema::hasTable('us_order_packing_list_orders')) {
            $links = DB::table('us_order_packing_list_orders')
                ->whereIn('order_id', array_keys($orderIds))
                ->whereNotNull('packing_list_id')
                ->get(['order_id', 'packing_list_id']);

            $missingIds = [];
            foreach ($links as $link) {
                $orderId = (int) $link->order_id;
                $packingId = (int) $link->packing_list_id;
                if ($packingId === 0 || !isset($orderIds[$orderId])) {
                    continue;
                }
                if (!isset($found[$orderId][$packingId])) {
                    $missingIds[$packingId] = true;
                }
            }

            $byId = $missingIds === []
                ? collect()
                : UsOrderPackingList::with('us_shipment')->whereIn('id', array_keys($missingIds))->get()->keyBy('id');

            foreach ($links as $link) {
                $orderId = (int) $link->order_id;
                $packingId = (int) $link->packing_list_id;
                if (isset($found[$orderId][$packingId]) || !isset($byId[$packingId])) {
                    continue;
                }
                $found[$orderId][$packingId] = $byId[$packingId];
            }
        }

        foreach ($orders as $order) {
            $lists = array_values($found[(int) $order->id] ?? []);
            $order->setRelation('packingLists', collect($lists)->unique('id')->values());
        }
    }

    /**
     * Order number on the customer report, prefixed by the plant it was sent to.
     * Shenzhen cn-sh, Wenzhou cn-wj, ColorWing cw, Westcott wc.
     */
    private function displayOrderNo(UsCustomerOrder $order): string
    {
        $ref = (string) $order->order_ref;
        $prefix = $this->facilityPrefix($order);

        return $prefix === '' ? $ref : strtoupper($prefix) . '-' . $ref;
    }

    private function facilityPrefix(UsCustomerOrder $order): string
    {
        $facility = $order->facility;
        $id = (int) ($order->facility_id ?? 0);
        $name = strtolower((string) optional($facility)->name);
        $code = strtolower(trim((string) optional($facility)->code));
        $haystack = trim($name . ' ' . $code);

        if ($haystack === '' && $id === 0) {
            return strtolower(trim((string) ($order->secondary_facility ?? ''))) === 'colorwing' ? 'cw' : '';
        }

        if ($id === 3 || $code === 'cw' || str_contains($haystack, 'colorwing') || str_contains($haystack, 'color wing')) {
            return 'cw';
        }
        if ($id === 4 || $code === 'wc' || str_contains($haystack, 'westcott')) {
            return 'wc';
        }
        if (in_array($code, ['cn-sh', 'cn_sh', 'shenzhen', 'shenzen', 'shezen'], true)
            || str_contains($haystack, 'shenz')
            || str_contains($haystack, 'shenzen')
            || str_contains($haystack, 'shezen')) {
            return 'cn-sh';
        }
        if (in_array($code, ['cn-wj', 'cn_wj', 'wenzhou', 'wenjoi', 'whenjoi'], true)
            || str_contains($haystack, 'wenz')
            || str_contains($haystack, 'wenjo')
            || str_contains($haystack, 'whenjo')) {
            return 'cn-wj';
        }

        return '';
    }
}
