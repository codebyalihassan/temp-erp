<?php

namespace App\Http\Controllers;

use App\Http\Controllers\UsCustomers\CustomerAgingReportController;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use App\UserUser;
use App\VendorPo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ShipmentTagController extends Controller
{
    public function index(Request $request)
    {
        // Fast shell only — cards load via browseData() AJAX.
        if ($request->ajax() || $request->boolean('ajax')) {
            return $this->browseData($request, 'v1');
        }

        $dateFilter = $request->input('date_filter', 'last_3_months');
        $logisticInfo = logisticInfo();
        $orders = collect();
        $po = collect();

        return view('vendor.voyager.shipment-tags.browse', compact('orders', 'po', 'dateFilter', 'logisticInfo'));
    }

    public function indexV2(Request $request)
    {
        // Fast shell only — cards load via browseData() AJAX.
        if ($request->ajax() || $request->boolean('ajax')) {
            return $this->browseData($request, 'v2');
        }

        $dateFilter = $request->input('date_filter', 'last_3_months');
        $logisticInfo = logisticInfo();
        $orders = collect();
        $po = collect();

        return view('vendor.voyager.shipment-tags.browse-v2', compact('orders', 'po', 'dateFilter', 'logisticInfo'));
    }

    /**
     * AJAX: render shipment-tag cards HTML for the selected date filter.
     */
    public function browseData(Request $request, string $version = 'v1')
    {
        $version = $request->input('version', $version) === 'v2' ? 'v2' : 'v1';
        $dateFilter = $request->input('date_filter', 'last_3_months');
        $orderNos = [];
        if (checkUserRoles('developer') && $request->filled('order_nos')) {
            $orderNos = array_filter(explode(',', (string) $request->order_nos));
        }

        $orders = $version === 'v2'
            ? $this->getShipmentTagsV2($request, $orderNos)
            : $this->getShipmentTags($request, $orderNos);

        $po = VendorPo::with(['customer', 'customer_ship_tos'])
            ->where('status', 2);
        $po = $this->applyDateFilterForPo($po, $dateFilter)->get();

        $logisticInfo = logisticInfo();
        $partial = $version === 'v2'
            ? 'vendor.voyager.shipment-tags.partials.cards-v2'
            : 'vendor.voyager.shipment-tags.partials.cards';

        $html = view($partial, compact('orders', 'po', 'logisticInfo'))->render();

        return response()->json([
            'status' => 'success',
            'html' => $html,
            'orders_count' => $orders->count(),
            'po_count' => $po->count(),
            'total_count' => $orders->count() + $po->count(),
            'date_filter' => $dateFilter,
        ]);
    }
    public function getShipmentTags($request, $orderNos = [])
    {
        // ddWithUserId(43,$orderNos);
        $user = Auth::user();

        $paymentHeads = DB::table('us_customer_account_payment_status_detail as payment_details')
            ->leftJoin('invoice_payment_heads as payment_heads', 'payment_heads.id', '=', 'payment_details.payment_head_id')
            ->whereNull('payment_details.deleted_at')
            ->whereNull('payment_heads.deleted_at')
            ->groupBy('payment_details.invoice_id')
            ->select(
                'payment_details.invoice_id',
                DB::raw('MIN(IFNULL(payment_heads.is_verified, 0)) as is_verified')
            );

        $hasInvoicePaymentTerm = Schema::hasColumn('invoices', 'payment_term_id');

        $select = [
                'us_customer_order.id',
                'us_customer_order.ref_order_id',
                'us_customer_order.job_date',
                'us_customer_order.change_shipment',
                'us_customer_order.is_delivered',
                'us_customer_order.country as order_country',
                'customers.name',
                'customers.company_name',
                'customers.phone_no as customer_phone_no',
                'customers.email as customer_email',
                'customer_ship_tos.name as ship_name',
                'customer_ship_tos.company_name as ship_company_name',
                'customer_ship_tos.address',
                'customer_ship_tos.city',
                'customer_ship_tos.state',
                'customer_ship_tos.zipcode',
                'customer_ship_tos.street',
                'customer_ship_tos.country as ship_to_country',
                'us_customer_order_details.job_name',
                'us_customer_order_details.ups_service as ups_service_id',
                'invoices.payment_status',
                'invoices.ups_shipment_service_id',
                'invoices.id as invoice_id',
                'customers.id as customer_id',
                'customers.terms',
                'invoices.total',
                'us_customer_order.approve_by_manager',
                'us_customer_order.approve_by',
                'users.name as approve_by_name',
                'ups_shipment_services.service as shipment_service_name',
                'payment_heads.is_verified',
                'payment_terms.name as payment_term_name',
                'payment_terms.customer_display_name as payment_term_display',
                'payment_terms.payment_type as payment_term_type',
                DB::raw('(SELECT COALESCE(SUM(p.amount),0) FROM us_customer_account_payment_status_detail p WHERE p.invoice_id = invoices.id AND p.deleted_at IS NULL) as amount_received'),
        ];
        if ($hasInvoicePaymentTerm) {
            $select[] = 'invoices.payment_term_id';
        }

        $orders = DB::table('us_customer_order')
            ->select($select)
            ->leftJoin('us_customer_order_details', 'us_customer_order_details.us_customer_order_id', '=', 'us_customer_order.id')
            ->leftJoin('customers', 'customers.id', '=', 'us_customer_order.customer_id')
            ->leftJoin('customer_ship_tos', 'customer_ship_tos.id', '=', 'us_customer_order.shipping_id')
            ->leftJoin('invoice_details', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
            ->leftJoin('invoices', 'invoices.id', '=', 'invoice_details.invoice_id')
            ->leftJoin('payment_terms', function ($join) use ($hasInvoicePaymentTerm) {
                if ($hasInvoicePaymentTerm) {
                    $join->on('payment_terms.id', '=', DB::raw('COALESCE(invoices.payment_term_id, customers.terms)'));
                } else {
                    $join->on('payment_terms.id', '=', 'customers.terms');
                }
            })
            ->leftJoinSub($paymentHeads, 'payment_heads', function ($join) {
                $join->on('payment_heads.invoice_id', '=', 'invoices.id');
            })
            ->leftJoin('ups_shipment_services', 'ups_shipment_services.id', '=', 'us_customer_order_details.ups_service') // ⭐ Added Join
            ->leftJoin('users', 'users.id', '=', 'us_customer_order.approve_by')

            ->where('us_customer_order.type', 5)
            ->where('us_customer_order.new_status', 3)
            // ->whereIn('customers.company_id', getCompanyIdForAccountantRole())
            ;
        if (!checkUserRoles('admin')) {


            $orders->where(function ($query) {
                $query->where(function ($q) {
                    $q->where(function ($query) {
                        $query->where('invoices.payment_status', 2)
                            ->where('payment_heads.is_verified', 1)
                        ;
                    })
                        ->orWhereIn('payment_terms.payment_type', ['credit', 'no_payment'])
                        ->orWhere('invoices.total', 0);
                })->orWhere('us_customer_order.approve_by_manager', 1);
            });
        }

        $user = Auth::user();
        if (checkUserRoles('sales')) {
            $childIds = [];
            if (checkUserRoles('sale-head')) {
                $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
            }
            $childIds[] = $user->id;
            $orders = $orders->whereIn('us_customer_order.sale_rep', $childIds);
        }

        // Apply date filter - default is last 3 months
        $dateFilter = $request->input('date_filter', 'last_3_months');
        if ($orderNos) {
            // ddWithUserId(43, $orderNos);
            $orders = $orders->whereIn('us_customer_order.ref_order_id', $orderNos);
        } else {
            $orders = $this->applyDateFilter($orders, $dateFilter);
        }


        $orders = $orders->orderBy('us_customer_order.id', 'desc')->get();

        // Account Hold: aging past-due balance, or open balance over the
        // customer's credit limit (even when the delivery/ship clock is not late yet).
        $holdByCustomer = $this->agingAccountHoldByCustomer(
            $orders->pluck('customer_id')->all()
        );

        // Mark Account Hold + shipment payment gate for badges/toggles
        foreach ($orders as $order) {
            $order->payment_term_overdue = !empty($holdByCustomer[(int) $order->customer_id]);
            $unverified = $order->is_verified !== null && (int) $order->is_verified === 0;
            $creditOrFree = \App\PaymentTerm::typeIsOpenAccount($order->payment_term_type ?? null)
                || (float) $order->total == 0;
            $order->shipment_payment_ok = orderMeetsShipmentPaymentRequirement(
                $order,
                $order->total,
                $order->amount_received,
                $order->terms
            );
            if ($unverified && !$creditOrFree) {
                $order->shipment_payment_ok = false;
            }
        }

        // Admin sees all production orders; others: Account Hold only after manager approval + payment rules.
        $isAdmin = checkUserRoles('admin');
        if (!$isAdmin) {
            $orders = $orders->filter(function ($order) {
                $customCheck = $order->ups_service_id != 10 || $order->ref_order_id == 7674 || $order->ref_order_id == 12676;
                if(!$customCheck){
                    return false;
                }
                $managerApproved = (int) $order->approve_by_manager === 1;
                if (!empty($order->payment_term_overdue) && !$managerApproved) {
                    return false;
                }
                if ($managerApproved) {
                    return true;
                }
                if (
                    \App\PaymentTerm::typeIsOpenAccount($order->payment_term_type ?? null)
                    || (float) $order->total == 0
                ) {
                    return true;
                }
                return !empty($order->shipment_payment_ok);
            })->values();
        }

        return $orders;
    }

    /**
     * Same as getShipmentTags, plus every linked shipment address from order_shipment_addresses.
     */
    public function getShipmentTagsV2($request, $orderNos = [])
    {
        $orders = $this->getShipmentTags($request, $orderNos);
        if ($orders->isEmpty()) {
            return $orders;
        }

        $orderIds = $orders->pluck('id')->map(fn ($id) => (int) $id)->all();
        $primaryByOrder = DB::table('us_customer_order')
            ->whereIn('id', $orderIds)
            ->pluck('shipping_id', 'id');

        $pivotQuery = DB::table('order_shipment_addresses')
            ->join('customer_ship_tos', 'customer_ship_tos.id', '=', 'order_shipment_addresses.shipment_id')
            ->whereIn('order_shipment_addresses.order_id', $orderIds)
            ->orderBy('order_shipment_addresses.id')
            ->select(
                'order_shipment_addresses.order_id',
                'customer_ship_tos.id as shipment_id',
                'customer_ship_tos.name as ship_name',
                'customer_ship_tos.company_name as ship_company_name',
                'customer_ship_tos.address',
                'customer_ship_tos.city',
                'customer_ship_tos.state',
                'customer_ship_tos.zipcode',
                'customer_ship_tos.street',
                'customer_ship_tos.country as ship_to_country'
            );

        if (Schema::hasColumn('customer_ship_tos', 'deleted_at')) {
            $pivotQuery->whereNull('customer_ship_tos.deleted_at');
        }

        $pivotRows = $pivotQuery->get()->groupBy('order_id');

        foreach ($orders as $order) {
            $primaryId = (int) ($primaryByOrder[$order->id] ?? 0);
            $order->shipping_id = $primaryId ?: null;

            $rows = $pivotRows->get($order->id) ?? collect();
            $addresses = $rows->map(function ($row) use ($primaryId) {
                return (object) [
                    'shipment_id' => (int) $row->shipment_id,
                    'ship_name' => $row->ship_name,
                    'ship_company_name' => $row->ship_company_name,
                    'address' => $row->address,
                    'city' => $row->city,
                    'state' => $row->state,
                    'zipcode' => $row->zipcode,
                    'street' => $row->street,
                    'ship_to_country' => $row->ship_to_country,
                    'formatted_address' => $this->formatShipmentTagAddress($row),
                    'display_name' => $this->formatShipmentTagShipName($row),
                    'is_primary' => $primaryId > 0 && $primaryId === (int) $row->shipment_id,
                ];
            })->values();

            // Fallback: primary ship-to from the original join when pivot has nothing yet.
            if ($addresses->isEmpty() && !empty($order->address)) {
                $addresses = collect([(object) [
                    'shipment_id' => $primaryId,
                    'ship_name' => $order->ship_name,
                    'ship_company_name' => $order->ship_company_name,
                    'address' => $order->address,
                    'city' => $order->city,
                    'state' => $order->state,
                    'zipcode' => $order->zipcode,
                    'street' => $order->street,
                    'ship_to_country' => $order->ship_to_country,
                    'formatted_address' => $this->formatShipmentTagAddress($order),
                    'display_name' => $this->formatShipmentTagShipName($order),
                    'is_primary' => true,
                ]]);
            } elseif ($addresses->isNotEmpty() && !$addresses->contains(fn ($a) => !empty($a->is_primary))) {
                $addresses[0]->is_primary = true;
            }

            $order->shipment_addresses = $addresses;
        }

        return $orders;
    }

    private function formatShipmentTagAddress($row): string
    {
        $address = (string) ($row->address ?? '');
        if (!empty($row->street)) {
            $address .= ', ' . $row->street;
        }
        if (!empty($row->city) && $row->city != 'null') {
            $address .= ', ' . $row->city;
        }
        if (!empty($row->state)) {
            $address .= ', ' . $row->state;
        }
        if (!empty($row->zipcode)) {
            $address .= ', ' . $row->zipcode;
        }
        if (!empty($row->ship_to_country) && $row->ship_to_country != 'usa') {
            $address .= ', ' . $row->ship_to_country;
        }

        return trim($address, ', ');
    }

    private function formatShipmentTagShipName($row): string
    {
        $shipName = (string) ($row->ship_name ?? '');
        if (!empty($row->ship_company_name)) {
            $shipName = $shipName !== ''
                ? $shipName . ', ' . $row->ship_company_name
                : (string) $row->ship_company_name;
        }

        return $shipName;
    }

    /**
     * @param  array<int, mixed>  $customerIds
     * @return array<int, bool>
     */
    private function agingAccountHoldByCustomer(array $customerIds): array
    {
        $customerIds = array_values(array_unique(array_filter(array_map('intval', $customerIds))));
        if ($customerIds === []) {
            return [];
        }

        $aging = app(CustomerAgingReportController::class);
        $customers = Customer::with('paymentTerm')->whereIn('id', $customerIds)->get()->keyBy('id');
        $holds = [];
        foreach ($customerIds as $id) {
            $customer = $customers->get($id);
            $holds[$id] = $customer
                && ($aging->customerHasOverdueBalance($customer) || customerExceedsCreditLimit($customer));
        }

        return $holds;
    }

    public function show($id)
    {
        // Shipment tags don't have individual detail pages, redirect to browse
        return redirect()->route('voyager.shipment-tags.index');
    }

    /**
     * Resource controller update: toggle change_shipment for the order (AJAX).
     */
    public function update(Request $request, $id)
    {
        if (!checkUserRoles('admin')) {
            return response()->json(['success' => false, 'message' => 'You are not authorized to change shipment'], 403);
        }
        $value = $request->input('approve_by_manager');
        if ($value !== null && $value !== '') {
            $value = (int) $value;
            if ($value !== 0 && $value !== 1) {
                $value = null;
            }
        }
        if ($value === null) {
            return response()->json(['success' => false, 'message' => 'Invalid change_shipment'], 400);
        }
        $order = UsCustomerOrder::with([
            'customer.paymentTerm',
            'inv_detail.invoice_main.customer_payment_status_detail',
        ])->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }
        // Manager/admin approval overrides Account Hold so logistics can still ship.
        $order->approve_by_manager = $value;
        $order->approve_by = Auth::user()->id;
        $order->save();

        return response()->json(['success' => true, 'message' => "Shipment Change Successfully"]);
    }

    private function applyDateFilter($query, $dateFilter)
    {
        $now = now();

        switch ($dateFilter) {
            case 'today':
                $query->whereDate('us_customer_order.job_date', $now->toDateString());
                break;
            case 'this_week':
                $startOfWeek = $now->copy()->startOfWeek()->toDateString();
                $endOfWeek = $now->copy()->endOfWeek()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfWeek, $endOfWeek]);
                break;
            case 'last_week':
                $lastWeek = $now->copy()->subWeek();
                $startOfLastWeek = $lastWeek->startOfWeek()->toDateString();
                $endOfLastWeek = $lastWeek->endOfWeek()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfLastWeek, $endOfLastWeek]);
                break;
            case 'this_month':
                $startOfMonth = $now->copy()->startOfMonth()->toDateString();
                $endOfMonth = $now->copy()->endOfMonth()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfMonth, $endOfMonth]);
                break;
            case 'last_month':
                $lastMonth = $now->copy()->subMonth();
                $startOfLastMonth = $lastMonth->startOfMonth()->toDateString();
                $endOfLastMonth = $lastMonth->endOfMonth()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfLastMonth, $endOfLastMonth]);
                break;
            case 'last_3_months':
                $threeMonthsAgo = $now->copy()->subMonths(3)->startOfMonth()->toDateString();
                $query->where('us_customer_order.job_date', '>=', $threeMonthsAgo);
                break;
            case 'last_6_months':
                $sixMonthsAgo = $now->copy()->subMonths(6)->startOfMonth()->toDateString();
                $query->where('us_customer_order.job_date', '>=', $sixMonthsAgo);
                break;
            case 'this_year':
                $startOfYear = $now->copy()->startOfYear()->toDateString();
                $endOfYear = $now->copy()->endOfYear()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfYear, $endOfYear]);
                break;
            case 'last_year':
                $lastYear = $now->copy()->subYear();
                $startOfLastYear = $lastYear->startOfYear()->toDateString();
                $endOfLastYear = $lastYear->endOfYear()->toDateString();
                $query->whereBetween('us_customer_order.job_date', [$startOfLastYear, $endOfLastYear]);
                break;
            case 'all':
                // No filter applied
                break;
        }

        return $query;
    }

    private function applyDateFilterForPo($query, $dateFilter)
    {
        $now = now();

        switch ($dateFilter) {
            case 'today':
                $query->whereDate('date', $now->toDateString());
                break;
            case 'this_week':
                $startOfWeek = $now->copy()->startOfWeek()->toDateString();
                $endOfWeek = $now->copy()->endOfWeek()->toDateString();
                $query->whereBetween('date', [$startOfWeek, $endOfWeek]);
                break;
            case 'last_week':
                $lastWeek = $now->copy()->subWeek();
                $startOfLastWeek = $lastWeek->startOfWeek()->toDateString();
                $endOfLastWeek = $lastWeek->endOfWeek()->toDateString();
                $query->whereBetween('date', [$startOfLastWeek, $endOfLastWeek]);
                break;
            case 'this_month':
                $startOfMonth = $now->copy()->startOfMonth()->toDateString();
                $endOfMonth = $now->copy()->endOfMonth()->toDateString();
                $query->whereBetween('date', [$startOfMonth, $endOfMonth]);
                break;
            case 'last_month':
                $lastMonth = $now->copy()->subMonth();
                $startOfLastMonth = $lastMonth->startOfMonth()->toDateString();
                $endOfLastMonth = $lastMonth->endOfMonth()->toDateString();
                $query->whereBetween('date', [$startOfLastMonth, $endOfLastMonth]);
                break;
            case 'last_3_months':
                $threeMonthsAgo = $now->copy()->subMonths(3)->startOfMonth()->toDateString();
                $query->where('date', '>=', $threeMonthsAgo);
                break;
            case 'last_6_months':
                $sixMonthsAgo = $now->copy()->subMonths(6)->startOfMonth()->toDateString();
                $query->where('date', '>=', $sixMonthsAgo);
                break;
            case 'this_year':
                $startOfYear = $now->copy()->startOfYear()->toDateString();
                $endOfYear = $now->copy()->endOfYear()->toDateString();
                $query->whereBetween('date', [$startOfYear, $endOfYear]);
                break;
            case 'last_year':
                $lastYear = $now->copy()->subYear();
                $startOfLastYear = $lastYear->startOfYear()->toDateString();
                $endOfLastYear = $lastYear->endOfYear()->toDateString();
                $query->whereBetween('date', [$startOfLastYear, $endOfLastYear]);
                break;
            case 'all':
                // No filter applied
                break;
        }

        return $query;
    }

    public function shipmentTagOrdersForAPIs(Request $request)
    {
        $orders = $this->getShipmentTags($request);
        return response()->json($orders);
    }
}
