<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EcommerceDashboardController extends Controller
{
    private const TEST_REP_IDS = [43, 54, 10];

    private const TEST_CUSTOMER_IDS = [1283];

    private const QUOTE_STATUS = [
        -3 => 'Soft Edit',
        0 => 'Created',
        1 => 'Processing',
        2 => 'Manager Approval',
        3 => 'CEO Approval',
        4 => 'Quote Created',
        5 => 'Estimate',
        6 => 'Cancel',
    ];

    private const INVOICE_STATUS = [
        0 => 'Draft',
        1 => 'Cancelled',
        2 => 'Approved',
    ];

    private const PAYMENT_STATUS = [
        0 => 'Not Paid',
        1 => 'Partially Paid',
        2 => 'Paid',
    ];

    public function leadOutcomes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'leads' => 'required|array|min:1|max:500',
            'leads.*.lead_ref' => 'required',
            'leads.*.created_at' => 'required|date',
            'leads.*.email' => 'nullable|string',
            'leads.*.phone' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        $leads = array_values($request->input('leads'));
        $byEmail = $this->customersByEmail($this->emailKeys($leads));
        $byPhone = $this->leadsNeedPhone($leads, $byEmail) ? $this->customersByPhone() : [];

        $matches = [];
        $customerIds = [];
        foreach ($leads as $i => $lead) {
            $match = $this->matchLead($lead, $byEmail, $byPhone);
            $matches[$i] = $match;
            if ($match['customer']) {
                $customerIds[] = (int) $match['customer']->id;
            }
        }
        $customerIds = array_values(array_unique($customerIds));

        $quotes = $this->quoteStats($customerIds);
        $orders = $this->orderStats($customerIds);
        $payments = $this->paymentStats($customerIds);
        $reps = $this->saleReps($matches);

        $data = [];
        foreach ($leads as $i => $lead) {
            $data[] = $this->leadRow($lead, $matches[$i], $quotes, $orders, $payments, $reps);
        }

        $matched = 0;
        foreach ($data as $row) {
            if ($row['matched']) {
                $matched++;
            }
        }

        return response()->json([
            'status' => 'success',
            'count' => count($data),
            'matched' => $matched,
            'data' => $data,
        ]);
    }

    public function getQuotes(Request $request)
    {
        $customerIds = $this->idList($request->input('customer_id'), 200);
        $repZohoId = trim((string) $request->input('rep_zoho_id', ''));
        if ($customerIds === [] && $repZohoId === '') {
            return $this->error('customer_id or rep_zoho_id is required.');
        }

        $status = strtolower(trim((string) $request->input('status', 'all')));
        if (!in_array($status, ['open', 'ordered', 'cancelled', 'all'], true)) {
            return $this->error('status must be open, ordered, cancelled, or all.');
        }

        $repIds = [];
        if ($repZohoId !== '') {
            $repIds = DB::table('users')
                ->where('zoho_client_id', $repZohoId)
                ->pluck('id')
                ->map(function ($id) {
                    return (int) $id;
                })
                ->all();
            if ($repIds === []) {
                return response()->json([
                    'status' => 'success',
                    'page' => 1,
                    'pages' => 1,
                    'total' => 0,
                    'data' => [],
                ]);
            }
        }

        $query = DB::table('us_customer_order_latests as q');
        if ($customerIds !== []) {
            $query->whereIn('q.customer_id', $customerIds);
        }
        if ($repIds !== []) {
            $query->whereIn('q.sale_representative_id', $repIds);
        }
        if ($request->filled('date_from')) {
            $query->where('q.created_at', '>=', $this->dayBounds($request->input('date_from'), $request->input('date_from'))[0]);
        }
        if ($request->filled('date_to')) {
            $query->where('q.created_at', '<=', $this->dayBounds($request->input('date_to'), $request->input('date_to'))[1]);
        }
        $this->applyQuoteStatusGroup($query, $status);

        $perPage = 200;
        $total = (clone $query)->count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, (int) $request->input('page', 1));

        $rows = $query
            ->orderByDesc('q.created_at')
            ->orderByDesc('q.id')
            ->skip(($page - 1) * $perPage)
            ->limit($perPage)
            ->get([
                'q.id',
                'q.ref_order_id',
                'q.job_date',
                'q.query_project_name',
                'q.status_order',
                'q.created_at',
                'q.quote_date',
                'q.sale_representative_id',
                'q.customer_id',
            ]);

        $ids = $rows->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $amounts = $this->quoteAmounts($ids);
        $orders = $this->ordersByQuoteId($ids);
        $customers = $this->customersById($rows->pluck('customer_id')->all());
        $reps = $this->usersById($rows->pluck('sale_representative_id')->all());
        $items = $this->quoteItems($ids);
        $versions = $this->quoteVersionCounts($ids);

        $data = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $statusOrder = (int) $row->status_order;
            $order = $orders[$id] ?? null;
            $data[] = [
                'rfq_id' => $id,
                'quote_ref' => sprintf('%04d', $row->ref_order_id) . date('-Y-m', strtotime((string) $row->job_date)),
                'subject' => $row->query_project_name,
                'created_at' => $this->iso($row->created_at),
                'quoted_at' => $this->iso($row->quote_date),
                'status' => self::QUOTE_STATUS[$statusOrder] ?? 'Unknown',
                'status_group' => $this->statusGroup($statusOrder, $order !== null),
                'amount' => $this->money($amounts[$id] ?? 0),
                'versions' => $versions[$id] ?? 0,
                'customer' => $this->customerPayload($customers[(int) $row->customer_id] ?? null),
                'sale_rep' => $this->repPayload($reps[(int) $row->sale_representative_id] ?? null),
                'order' => $this->orderPayload($order),
                'items' => $items[$id] ?? [],
            ];
        }

        return response()->json([
            'status' => 'success',
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'data' => $data,
        ]);
    }

    public function quotes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'rep_id' => 'nullable|string',
            'skip' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        [$skip, $limit] = $this->pageParams($request, 100);
        $repIds = $this->repIds($request->input('rep_id'));
        if ($request->filled('rep_id') && $repIds === []) {
            return response()->json(['status' => 'success', 'total' => 0, 'data' => []]);
        }

        [$from, $to] = $this->dayBounds($request->input('date_from'), $request->input('date_to'));

        $query = DB::table('us_customer_order_latests as q')
            ->whereIn('q.status_order', [4, 5])
            ->whereBetween('q.quote_date', [$from, $to]);
        if ($repIds !== []) {
            $query->whereIn('q.sale_representative_id', $repIds);
        }

        $total = (clone $query)->count();
        $rows = $query
            ->orderByDesc('q.quote_date')
            ->orderByDesc('q.id')
            ->skip($skip)
            ->limit($limit)
            ->get([
                'q.id',
                'q.ref_order_id',
                'q.job_date',
                'q.status_order',
                'q.created_at',
                'q.quote_date',
                'q.sale_representative_id',
                'q.customer_id',
            ]);

        $ids = $rows->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $amounts = $this->quoteAmounts($ids);
        $customers = $this->customersById($rows->pluck('customer_id')->all());
        $reps = $this->usersById($rows->pluck('sale_representative_id')->all());

        $data = [];
        foreach ($rows as $row) {
            $statusOrder = (int) $row->status_order;
            $data[] = [
                'id' => (int) $row->id,
                'ref' => sprintf('%04d', $row->ref_order_id) . date('-Y-m', strtotime((string) $row->job_date)),
                'status_order' => $statusOrder,
                'status' => self::QUOTE_STATUS[$statusOrder] ?? 'Unknown',
                'created_at' => $this->iso($row->created_at),
                'quoted_at' => $this->iso($row->quote_date),
                'amount' => $this->money($amounts[(int) $row->id] ?? 0),
                'sale_rep' => $this->repPayload($reps[(int) $row->sale_representative_id] ?? null),
                'customer' => $this->customerPayload($customers[(int) $row->customer_id] ?? null),
            ];
        }

        return response()->json([
            'status' => 'success',
            'total' => $total,
            'data' => $data,
        ]);
    }

    public function orders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'rep_id' => 'nullable|string',
            'skip' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:500',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        [$skip, $limit] = $this->pageParams($request, 100);
        $repIds = $this->repIds($request->input('rep_id'));
        if ($request->filled('rep_id') && $repIds === []) {
            return response()->json(['status' => 'success', 'total' => 0, 'data' => []]);
        }

        [$from, $to] = $this->dayBounds($request->input('date_from'), $request->input('date_to'));

        $query = DB::table('invoices');
        $this->applySaleInvoiceScope($query, 'invoices');
        $query->whereBetween('invoices.date', [$from, $to]);
        if ($repIds !== []) {
            $query->whereIn('invoices.sale_rep', $repIds);
        }

        $total = (clone $query)->count();
        $rows = $query
            ->orderByDesc('invoices.date')
            ->orderByDesc('invoices.id')
            ->skip($skip)
            ->limit($limit)
            ->get([
                'invoices.id',
                'invoices.date',
                'invoices.status',
                'invoices.payment_status',
                'invoices.total',
                'invoices.po_num',
                'invoices.sale_rep',
                'invoices.customer_id',
            ]);

        $ids = $rows->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        $paid = $this->amountPaidByInvoice($ids);
        $customers = $this->customersById($rows->pluck('customer_id')->all());
        $reps = $this->usersById($rows->pluck('sale_rep')->all());

        $data = [];
        foreach ($rows as $row) {
            $status = (int) $row->status;
            $paymentStatus = $row->payment_status === null ? null : (int) $row->payment_status;
            $data[] = [
                'id' => (int) $row->id,
                'inv_ref' => sprintf('%04d', $row->id) . date('-Y-m', strtotime((string) $row->date)),
                'status' => $status,
                'status_label' => self::INVOICE_STATUS[$status] ?? 'Unknown',
                'payment_status' => $paymentStatus,
                'payment_status_label' => $paymentStatus === null ? null : (self::PAYMENT_STATUS[$paymentStatus] ?? 'Unknown'),
                'invoice_date' => $this->iso($row->date),
                'total_amount' => $this->money($row->total),
                'amount_paid' => $this->money($paid[(int) $row->id] ?? 0),
                'quote_id' => $this->quoteIdFromPo($row->po_num),
                'sale_rep' => $this->repPayload($reps[(int) $row->sale_rep] ?? null),
                'customer' => $this->customerPayload($customers[(int) $row->customer_id] ?? null),
            ];
        }

        return response()->json([
            'status' => 'success',
            'total' => $total,
            'data' => $data,
        ]);
    }

    private function leadRow(array $lead, array $match, array $quotes, array $orders, array $payments, $reps): array
    {
        $customer = $match['customer'];
        if (!$customer) {
            return [
                'lead_ref' => (string) $lead['lead_ref'],
                'matched' => false,
                'matched_by' => null,
                'ambiguous' => false,
                'customer' => null,
                'sale_rep' => null,
                'quotes' => $this->emptyBucket(),
                'orders' => $this->emptyBucket(),
                'payments' => $this->emptyBucket(),
                'is_new_customer' => null,
            ];
        }

        $id = (int) $customer->id;
        $pay = $payments[$id] ?? null;
        $firstPay = $pay ? $this->day($pay->first_at) : null;
        $leadDay = $this->day($lead['created_at']);

        return [
            'lead_ref' => (string) $lead['lead_ref'],
            'matched' => true,
            'matched_by' => $match['matched_by'],
            'ambiguous' => $match['ambiguous'],
            'customer' => [
                'id' => $id,
                'company_name' => $customer->company_name,
                'zoho_id' => $this->zohoString($customer->zoho_ref_id),
                'created_at' => $this->iso($customer->created_at),
            ],
            'sale_rep' => $this->repPayload($reps[(int) $customer->sale_representative] ?? null),
            'quotes' => $this->statBucket($quotes[$id] ?? null, false),
            'orders' => $this->statBucket($orders[$id] ?? null, false),
            'payments' => $this->statBucket($pay, true),
            'is_new_customer' => $firstPay === null || ($leadDay !== null && $firstPay >= $leadDay),
        ];
    }

    private function matchLead(array $lead, array $byEmail, array $byPhone): array
    {
        $emailKey = $this->normalizeEmail($lead['email'] ?? '');
        if ($emailKey !== '' && isset($byEmail[$emailKey])) {
            return $this->pickMatch($byEmail[$emailKey], 'email');
        }

        $phoneKey = $this->normalizePhone($lead['phone'] ?? '');
        if ($phoneKey !== '' && isset($byPhone[$phoneKey])) {
            return $this->pickMatch($byPhone[$phoneKey], 'phone');
        }

        return ['customer' => null, 'matched_by' => null, 'ambiguous' => false];
    }

    private function pickMatch(array $customers, string $by): array
    {
        return [
            'customer' => $customers[0],
            'matched_by' => $by,
            'ambiguous' => count($customers) > 1,
        ];
    }

    private function leadsNeedPhone(array $leads, array $byEmail): bool
    {
        foreach ($leads as $lead) {
            $emailKey = $this->normalizeEmail($lead['email'] ?? '');
            if ($emailKey !== '' && isset($byEmail[$emailKey])) {
                continue;
            }
            if ($this->normalizePhone($lead['phone'] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }

    private function emailKeys(array $leads): array
    {
        $keys = [];
        foreach ($leads as $lead) {
            $key = $this->normalizeEmail($lead['email'] ?? '');
            if ($key !== '') {
                $keys[$key] = $key;
            }
        }

        return array_values($keys);
    }

    private function customersByEmail(array $emails): array
    {
        if ($emails === []) {
            return [];
        }

        $rows = collect();
        foreach (array_chunk($emails, 200) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $found = DB::table('customers')
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(TRIM(email)) IN (' . $placeholders . ')', $chunk)
                ->select($this->customerColumns())
                ->get();
            $rows = $rows->concat($found);
        }

        $map = [];
        foreach ($rows as $customer) {
            $key = $this->normalizeEmail($customer->email ?? '');
            if ($key === '') {
                continue;
            }
            $map[$key][(int) $customer->id] = $customer;
        }

        return $this->sortGroups($map);
    }

    private function customersByPhone(): array
    {
        $rows = DB::table('customers')
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('phone_no')->where('phone_no', '!=', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('mobile')->where('mobile', '!=', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('whatsapp')->where('whatsapp', '!=', '');
                });
            })
            ->select($this->customerColumns())
            ->get();

        $map = [];
        foreach ($rows as $customer) {
            $seen = [];
            foreach (['phone_no', 'mobile', 'whatsapp'] as $field) {
                $key = $this->normalizePhone($customer->{$field} ?? '');
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $map[$key][(int) $customer->id] = $customer;
            }
        }

        return $this->sortGroups($map);
    }

    private function sortGroups(array $map): array
    {
        $out = [];
        foreach ($map as $key => $byId) {
            $list = array_values($byId);
            usort($list, function ($a, $b) {
                $ta = $a->created_at ?: '9999-12-31 23:59:59';
                $tb = $b->created_at ?: '9999-12-31 23:59:59';
                $cmp = strcmp((string) $ta, (string) $tb);
                if ($cmp !== 0) {
                    return $cmp;
                }

                return ((int) $a->id) <=> ((int) $b->id);
            });
            $out[$key] = $list;
        }

        return $out;
    }

    private function customerColumns(): array
    {
        return [
            'id',
            'company_name',
            'zoho_ref_id',
            'email',
            'phone_no',
            'mobile',
            'whatsapp',
            'sale_representative',
            'created_at',
        ];
    }

    private function quoteStats(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $rows = DB::table('us_customer_order_latests as q')
            ->leftJoin('us_customer_order_latest_details as d', function ($join) {
                $join->on('d.us_customer_order_id', '=', 'q.id')
                    ->whereNull('d.deleted_at');
            })
            ->whereIn('q.customer_id', $customerIds)
            ->whereIn('q.status_order', [4, 5])
            ->groupBy('q.customer_id')
            ->select(
                'q.customer_id',
                DB::raw('COUNT(DISTINCT q.id) as row_count'),
                DB::raw('MIN(q.quote_date) as first_at'),
                DB::raw('MAX(q.quote_date) as last_at'),
                DB::raw("COALESCE(SUM(CAST(REPLACE(REPLACE(IFNULL(d.final_price1, '0'), ',', ''), '$', '') AS DECIMAL(14,2))), 0) as total_amount")
            )
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->customer_id] = $row;
        }

        return $out;
    }

    private function orderStats(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $query = DB::table('invoices');
        $this->applySaleInvoiceScope($query, 'invoices');
        $rows = $query
            ->whereIn('invoices.customer_id', $customerIds)
            ->groupBy('invoices.customer_id')
            ->select(
                'invoices.customer_id',
                DB::raw('COUNT(*) as row_count'),
                DB::raw('MIN(invoices.date) as first_at'),
                DB::raw('MAX(invoices.date) as last_at'),
                DB::raw('COALESCE(SUM(invoices.total), 0) as total_amount')
            )
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->customer_id] = $row;
        }

        return $out;
    }

    private function paymentStats(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $rows = DB::table('invoice_payment_heads')
            ->whereNull('deleted_at')
            ->whereIn('customer_id', $customerIds)
            ->whereNotIn('customer_id', self::TEST_CUSTOMER_IDS)
            ->whereNotIn('sale_rep', self::TEST_REP_IDS)
            ->groupBy('customer_id')
            ->select(
                'customer_id',
                DB::raw('COUNT(*) as row_count'),
                DB::raw('MIN(date) as first_at'),
                DB::raw('MAX(date) as last_at'),
                DB::raw('COALESCE(SUM(total_amount), 0) as total_amount')
            )
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->customer_id] = $row;
        }

        return $out;
    }

    private function applySaleInvoiceScope($query, string $alias): void
    {
        $col = function (string $name) use ($alias) {
            return $alias . '.' . $name;
        };

        $query->whereNull($col('deleted_at'))
            ->where($col('status'), 2)
            ->where(function ($q) use ($col) {
                $q->whereNull($col('delete_status'))
                    ->orWhere($col('delete_status'), 0);
            })
            ->where(function ($q) use ($col) {
                $q->whereNull($col('invoice_type'))
                    ->orWhere($col('invoice_type'), 0);
            })
            ->where(function ($q) use ($col) {
                $q->whereNull($col('po_num'))
                    ->orWhere($col('po_num'), '!=', 'merge');
            });
    }

    private function saleReps(array $matches)
    {
        $ids = [];
        foreach ($matches as $match) {
            if ($match['customer'] && $match['customer']->sale_representative) {
                $ids[] = (int) $match['customer']->sale_representative;
            }
        }

        return $this->usersById($ids);
    }

    private function usersById(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        $out = [];
        foreach (DB::table('users')->whereIn('id', $ids)->get(['id', 'name', 'zoho_client_id']) as $user) {
            $out[(int) $user->id] = $user;
        }

        return $out;
    }

    private function customersById(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        $out = [];
        foreach (DB::table('customers')->whereIn('id', $ids)->get(['id', 'company_name', 'zoho_ref_id','status_active']) as $customer) {
            $out[(int) $customer->id] = $customer;
        }

        return $out;
    }

    private function idList($value, int $max): array
    {
        $ids = [];
        foreach (explode(',', (string) $value) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part)) {
                $ids[] = (int) $part;
            }
        }
        $ids = array_values(array_unique($ids));

        return array_slice($ids, 0, $max);
    }

    private function applyQuoteStatusGroup($query, string $status): void
    {
        $ordered = function ($q) {
            $q->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.po_num', 'q.id')
                ->where('invoices.status', 2)
                ->whereNull('invoices.deleted_at')
                ->where(function ($w) {
                    $w->whereNull('invoices.delete_status')->orWhere('invoices.delete_status', 0);
                })
                ->where(function ($w) {
                    $w->whereNull('invoices.invoice_type')->orWhere('invoices.invoice_type', 0);
                })
                ->where(function ($w) {
                    $w->whereNull('invoices.po_num')->orWhere('invoices.po_num', '!=', 'merge');
                });
        };

        if ($status === 'cancelled') {
            $query->where('q.status_order', 6);
        } elseif ($status === 'ordered') {
            $query->whereExists($ordered);
        } elseif ($status === 'open') {
            $query->whereIn('q.status_order', [4, 5])->whereNotExists($ordered);
        }
    }

    private function statusGroup(int $statusOrder, bool $ordered): string
    {
        if ($statusOrder === 6) {
            return 'cancelled';
        }
        if ($ordered) {
            return 'ordered';
        }
        if (in_array($statusOrder, [4, 5], true)) {
            return 'open';
        }

        return 'pending';
    }

    private function ordersByQuoteId(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $query = DB::table('invoices')->whereIn('po_num', array_map('strval', $ids));
        $this->applySaleInvoiceScope($query, 'invoices');
        $rows = $query->orderByDesc('invoices.id')->get([
            'invoices.id',
            'invoices.po_num',
            'invoices.date',
            'invoices.total',
        ]);

        $out = [];
        foreach ($rows as $row) {
            $quoteId = $this->quoteIdFromPo($row->po_num);
            if ($quoteId && !isset($out[$quoteId])) {
                $out[$quoteId] = $row;
            }
        }

        return $out;
    }

    private function orderPayload($invoice): array
    {
        if (!$invoice) {
            return [
                'ordered' => false,
                'order_ref' => null,
                'invoice_number' => null,
                'ordered_at' => null,
                'amount' => null,
            ];
        }

        $ref = sprintf('%04d', $invoice->id) . date('-Y-m', strtotime((string) $invoice->date));

        return [
            'ordered' => true,
            'order_ref' => $ref,
            'invoice_number' => $ref,
            'ordered_at' => $this->iso($invoice->date),
            'amount' => $this->money($invoice->total),
        ];
    }

    private function quoteItems(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $details = DB::table('us_customer_order_latest_details as d')
            ->leftJoin('us_customer_order_img as p', 'p.id', '=', 'd.image')
            ->leftJoin('us_order_materials as m', 'm.id', '=', 'd.board_id')
            ->whereIn('d.us_customer_order_id', $ids)
            ->whereNull('d.deleted_at')
            ->get([
                'd.us_customer_order_id',
                'd.dimension',
                'd.sku_qty1',
                'd.sku_qty2',
                'd.sku_qty3',
                'd.final_unit_price1',
                'd.final_unit_price2',
                'd.final_unit_price3',
                'p.img_name as product',
                'm.product_name as material',
            ]);

        $out = [];
        foreach ($details as $detail) {
            $id = (int) $detail->us_customer_order_id;
            $quantities = array_values(array_filter(array_merge(
                $this->jsonList($detail->sku_qty1),
                $this->jsonList($detail->sku_qty2),
                $this->jsonList($detail->sku_qty3)
            ), function ($qty) {
                return $qty !== null && $qty !== '';
            }));
            $prices = array_values(array_filter([
                $this->parsePrice($detail->final_unit_price1) ?: null,
                $this->parsePrice($detail->final_unit_price2) ?: null,
                $this->parsePrice($detail->final_unit_price3) ?: null,
            ], function ($price) {
                return $price !== null;
            }));
            $out[$id][] = [
                'product' => $detail->product,
                'material' => $detail->material,
                'dimension' => json_decode((string) $detail->dimension, true),
                'quantities' => $quantities,
                'prices' => $prices,
            ];
        }

        return $out;
    }

    private function quoteVersionCounts(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('quote_versions as v')
            ->join('us_customer_order_latest_details as d', 'd.id', '=', 'v.query_detail_id')
            ->whereIn('d.us_customer_order_id', $ids)
            ->whereNull('d.deleted_at')
            ->groupBy('d.us_customer_order_id')
            ->select('d.us_customer_order_id', DB::raw('COUNT(v.id) as versions'))
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->us_customer_order_id] = (int) $row->versions;
        }

        return $out;
    }

    private function jsonList($value): array
    {
        $decoded = json_decode((string) $value, true);
        if (!is_array($decoded)) {
            return $value === null || $value === '' ? [] : [$value];
        }

        return array_values($decoded);
    }

    private function quoteAmounts(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('us_customer_order_latest_details')
            ->whereIn('us_customer_order_id', $ids)
            ->whereNull('deleted_at')
            ->get(['us_customer_order_id', 'final_price1']);

        $amounts = [];
        foreach ($rows as $row) {
            $id = (int) $row->us_customer_order_id;
            $amounts[$id] = ($amounts[$id] ?? 0) + $this->parsePrice($row->final_price1);
        }

        return $amounts;
    }

    private function amountPaidByInvoice(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('us_customer_account_payment_status_detail')
            ->whereIn('invoice_id', $ids)
            ->whereNull('deleted_at')
            ->groupBy('invoice_id')
            ->select('invoice_id', DB::raw('COALESCE(SUM(amount), 0) as amount_paid'))
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->invoice_id] = (float) $row->amount_paid;
        }

        return $out;
    }

    private function statBucket($row, bool $asDay): array
    {
        if (!$row) {
            return $this->emptyBucket();
        }

        return [
            'count' => (int) $row->row_count,
            'first_at' => $asDay ? $this->day($row->first_at) : $this->iso($row->first_at),
            'last_at' => $asDay ? $this->day($row->last_at) : $this->iso($row->last_at),
            'total_amount' => $this->money($row->total_amount),
        ];
    }

    private function emptyBucket(): array
    {
        return [
            'count' => 0,
            'first_at' => null,
            'last_at' => null,
            'total_amount' => 0,
        ];
    }

    private function customerPayload($customer): ?array
    {
        if (!$customer) {
            return null;
        }

        return [
            'id' => (int) $customer->id,
            'company_name' => $customer->company_name,
            'zoho_id' => $this->zohoString($customer->zoho_ref_id),
            'status' => $customer->status_active,
        ];
    }

    private function repPayload($user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'zoho_id' => $this->zohoString($user->zoho_client_id),
        ];
    }

    private function quoteIdFromPo($po): ?int
    {
        if ($po === null || $po === '' || !ctype_digit((string) $po)) {
            return null;
        }

        return (int) $po;
    }

    private function repIds(?string $repId): array
    {
        if ($repId === null || trim($repId) === '') {
            return [];
        }

        $ids = [];
        foreach (explode(',', $repId) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part)) {
                $ids[] = (int) $part;
            }
        }

        return array_values(array_unique($ids));
    }

    private function pageParams(Request $request, int $defaultLimit): array
    {
        $skip = max(0, (int) $request->input('skip', 0));
        $limit = (int) $request->input('limit', $defaultLimit);
        if ($limit < 1) {
            $limit = $defaultLimit;
        }

        return [$skip, min(500, $limit)];
    }

    private function dayBounds(string $from, string $to): array
    {
        $tz = config('app.timezone');

        return [
            Carbon::parse($from, $tz)->startOfDay()->format('Y-m-d H:i:s'),
            Carbon::parse($to, $tz)->endOfDay()->format('Y-m-d H:i:s'),
        ];
    }

    private function normalizeEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || $digits === '') {
            return '';
        }
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }

        return strlen($digits) >= 7 ? $digits : '';
    }

    private function parsePrice($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        $clean = str_replace([',', '$', ' '], '', (string) $value);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function money($value): float
    {
        return round((float) $value, 2);
    }

    private function iso($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->toIso8601String();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function day($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function zohoString($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function error(string $message)
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 422);
    }
}
