<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait ApiHelpers
{
    protected function businessTz(): string
    {
        return config('print247_ceo_dashboard.timezone', 'America/Chicago');
    }

    protected function currency(): string
    {
        return config('print247_ceo_dashboard.currency', 'USD');
    }

    protected function perPage(Request $request): int
    {
        $max = (int) config('print247_ceo_dashboard.pagination.max_per_page', 500);
        $default = (int) config('print247_ceo_dashboard.pagination.default_per_page', 200);
        $perPage = (int) $request->input('per_page', $default);

        return max(1, min($perPage, $max));
    }

    protected function page(Request $request): int
    {
        return max(1, (int) $request->input('page', 1));
    }

    /** Inclusive from/to calendar dates in business TZ → app-TZ datetime bounds. */
    protected function dateRangeBounds(?string $from, ?string $to): ?array
    {
        if (!$from && !$to) {
            return null;
        }

        $tz = $this->businessTz();
        $appTz = config('app.timezone', 'UTC');

        try {
            $start = $from
                ? Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay()
                : Carbon::createFromFormat('Y-m-d', '2000-01-01', $tz)->startOfDay();
            $end = $to
                ? Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay()
                : Carbon::now($tz)->endOfDay();
        } catch (\Exception $e) {
            return null;
        }

        // Pass through from/to calendar strings for DATE(column) modes (no TX→app shift).
        // start_date/end_date stay as the business-calendar labels React sent.
        return [
            'start' => $start->copy()->timezone($appTz),
            'end' => $end->copy()->timezone($appTz),
            'start_date' => $from ?: $start->toDateString(),
            'end_date' => $to ?: $end->toDateString(),
        ];
    }

    protected function parseUpdatedSince(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value)->utc();
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function toUtcIso($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->utc()->format('Y-m-d\TH:i:s\Z');
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function toDateOnly($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function money($value): float
    {
        return round((float) $value, 2);
    }

    /**
     * Apply common list filters.
     *
     * Aligned with MobileDashboardRepository where relevant:
     * - invoices: main date = created_at (getInvoiceAnalysis)
     * - payments: main date = commision_month (getSaleAnalysis)
     *
     * @param  string  $mainDateColumn  Column used by from/to
     * @param  bool  $mainDateIsDateOnly  When true, compare as Y-m-d in business TZ
     * @param  string|null  $repColumn
     * @param  string  $updatedAtColumn
     * @param  string|null  $deletedAtColumn  Soft-delete column; when updated_since set, include trashed
     * @param  string  $defaultSort
     * @param  string  $mainDateMode  auto|datetime|date|commission_month|date_on_datetime
     * @param  bool  $applyMainDateFilter  When false, skip from/to on the main date column (still applies updated_since / rep / sort)
     */
    protected function applyListFilters(
        Builder $query,
        Request $request,
        string $mainDateColumn,
        bool $mainDateIsDateOnly = false,
        ?string $repColumn = null,
        string $updatedAtColumn = 'updated_at',
        ?string $deletedAtColumn = 'deleted_at',
        string $defaultSort = '-created_at',
        string $mainDateMode = 'auto',
        bool $applyMainDateFilter = true
    )
    {
        if ($mainDateMode === 'auto') {
            $mainDateMode = $mainDateIsDateOnly ? 'date' : 'datetime';
        }

        $from = $request->input('from');
        $to = $request->input('to');
        if (($from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) ||
            ($to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))) {
            return $this->error('invalid_parameter', '`from` and `to` must be dates (YYYY-MM-DD)', 422);
        }

        $bounds = $this->dateRangeBounds($from, $to);
        if (($from || $to) && $bounds === null) {
            return $this->error('invalid_parameter', '`from` / `to` could not be parsed', 422);
        }

        $updatedSince = $this->parseUpdatedSince($request->input('updated_since'));
        if ($request->filled('updated_since') && !$updatedSince) {
            return $this->error('invalid_parameter', '`updated_since` must be an ISO 8601 timestamp', 422);
        }

        if ($updatedSince && $deletedAtColumn) {
            $model = $query->getModel();
            $usesSoftDeletes = in_array(
                \Illuminate\Database\Eloquent\SoftDeletes::class,
                class_uses_recursive($model),
                true
            );
            if ($usesSoftDeletes) {
                $query->withTrashed();
            }
        }

        if ($applyMainDateFilter && $bounds) {
            if ($mainDateMode === 'commission_month' || $mainDateColumn === 'commision_month'
                || substr($mainDateColumn, -16) === 'commision_month') {
                $months = $this->commissionMonthsBetween($bounds['start_date'], $bounds['end_date']);
                if (empty($months)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $commissionCol = (strpos($mainDateColumn, '.') !== false)
                        ? $mainDateColumn
                        : 'commision_month';
                    $query->whereIn($commissionCol, $months);
                }
            } elseif ($mainDateMode === 'date_on_datetime') {
                // Match MobileDashboardRepository MONTH/YEAR(created_at): compare DATE(column)
                // to from/to calendar strings — do NOT shift Texas midnight into app TZ.
                $query->whereRaw('DATE(' . $mainDateColumn . ') >= ?', [$bounds['start_date']])
                    ->whereRaw('DATE(' . $mainDateColumn . ') <= ?', [$bounds['end_date']]);
            } elseif ($mainDateIsDateOnly || $mainDateMode === 'date') {
                $query->whereBetween($mainDateColumn, [$bounds['start_date'], $bounds['end_date']]);
            } else {
                $query->whereBetween($mainDateColumn, [$bounds['start'], $bounds['end']]);
            }
        }

        if ($updatedSince) {
            $appTz = config('app.timezone', 'UTC');
            $sinceLocal = $updatedSince->copy()->timezone($appTz);
            $query->where(function ($q) use ($sinceLocal, $updatedAtColumn, $deletedAtColumn) {
                $q->where($updatedAtColumn, '>=', $sinceLocal);
                if ($deletedAtColumn) {
                    $q->orWhere($deletedAtColumn, '>=', $sinceLocal);
                }
            });
        }

        if ($repColumn && $request->filled('rep_id')) {
            $query->where($repColumn, (int) $request->input('rep_id'));
        }

        $sort = $request->input('sort', $defaultSort);
        $this->applySort($query, $sort);

        return $query;
    }

    /** YYYY-MM keys overlapping inclusive business-calendar from/to (getSaleAnalysis). */
    protected function commissionMonthsBetween(string $startDate, string $endDate): array
    {
        try {
            $cursor = Carbon::createFromFormat('Y-m-d', $startDate, $this->businessTz())->startOfMonth();
            $end = Carbon::createFromFormat('Y-m-d', $endDate, $this->businessTz())->startOfMonth();
        } catch (\Exception $e) {
            return [];
        }

        if ($cursor->gt($end)) {
            return [];
        }

        $months = [];
        while ($cursor->lte($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
    }

    protected function applySort(Builder $query, string $sort): void
    {
        $direction = 'asc';
        $column = $sort;
        if (strpos($sort, '-') === 0) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }

        $allowed = [
            'id', 'created_at', 'updated_at', 'date', 'total', 'name', 'email',
            'job_date', 'invoice_date', 'received_at', 'accepted_at', 'rfq_received_at',
            'occurred_at', 'last_activity_at', 'commision_month',
        ];

        // Map API field names → DB columns (aligned with dashboard repository)
        $map = [
            'invoice_date' => 'created_at',
            'received_at' => 'commision_month',
            'accepted_at' => 'created_at',
            'rfq_received_at' => 'created_at',
            'occurred_at' => 'created_at',
            'last_activity_at' => 'updated_at',
        ];

        $column = $map[$column] ?? $column;
        if (!in_array($column, $allowed, true) && !in_array($column, array_values($map), true)) {
            $column = 'id';
            $direction = 'desc';
        }

        $query->orderBy($column, $direction);
    }

    protected function paginateCollection(Builder $query, Request $request): array
    {
        $perPage = $this->perPage($request);
        $page = $this->page($request);

        // Faster COUNT when query has joins / selectRaw aggregates (e.g. invoice paid join).
        // Use distinct id from the base table when possible.
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'items' => $paginator->getCollection(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'generated_at' => Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),
                'timezone' => $this->businessTz(),
            ],
        ];
    }

    protected function listResponse(array $data, array $meta): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => $meta,
        ]);
    }

    protected function itemResponse($data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    protected function error(string $code, string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }

    protected function excludedCustomerIds(): array
    {
        return config('print247_ceo_dashboard.excluded_customer_ids', []);
    }

    protected function excludedRepIds(): array
    {
        return config('print247_ceo_dashboard.excluded_rep_ids', []);
    }

    /** Map invoice payment_status + balance to dashboard status string. */
    protected function mapInvoiceStatus($invoice, float $amountPaid, float $balance): string
    {
        if (!empty($invoice->deleted_at) || !empty($invoice->delete_status) || (int) ($invoice->status ?? 0) === 1) {
            return 'cancelled';
        }

        $paymentStatus = (int) ($invoice->payment_status ?? 0);
        if ($paymentStatus === 2 || ($balance <= 0.009 && $amountPaid > 0)) {
            return 'paid';
        }
        if ($paymentStatus === 1 || ($amountPaid > 0 && $balance > 0)) {
            return 'partially_paid';
        }

        // status 2 = active/converted in ERP; otherwise treat as issued/draft
        if ((int) ($invoice->status ?? 0) === 2) {
            $due = $invoice->due_date ?? null;
            if ($due && Carbon::parse($due)->isPast() && $balance > 0) {
                return 'overdue';
            }
            return 'issued';
        }

        return 'draft';
    }

    /** Quote status_order → dashboard status. */
    protected function mapQuoteStatus(int $statusOrder, bool $hasAcceptedInvoice = false): string
    {
        if ($statusOrder === 6) {
            return 'cancel';
        }
        if ($statusOrder === 5) {
            return 'accepted';
        }
        if ($statusOrder === 4) {
            return 'sent';
        }
        if (in_array($statusOrder, [2, 3], true)) {
            return 'pricing';
        }

        // 0 or 1
        return 'created';
    }

    /** Lead exhibition status → status_group. */
    protected function mapLeadStatusGroup($status): string
    {
        $s = (int) $status;
        if (in_array($s, [3, 4], true)) {
            return 'won';
        }
        if (in_array($s, [5, 6, 9], true)) {
            return 'lost';
        }
        if ($s >= 2) {
            return 'working';
        }

        return 'new';
    }

    /** Production order stage from us_customer_order flags. */
    protected function mapOrderStage($order): string
    {
        if ((int) ($order->new_status ?? 0) === 50) {
            return 'cancelled';
        }
        if (!empty($order->is_delivered) || !empty($order->delivery_date)) {
            return 'delivered';
        }
        if ((int) ($order->ship_status ?? 0) >= 1) {
            return 'shipped';
        }
        if ((int) ($order->new_status ?? 0) === 3) {
            return 'production';
        }

        return 'artwork';
    }

    protected function mapPaymentMethod($methodName): string
    {
        $n = strtolower((string) $methodName);
        if ($n === '') {
            return 'other';
        }
        if (strpos($n, 'card') !== false || strpos($n, 'stripe') !== false || strpos($n, 'credit') !== false
            || strpos($n, 'visa') !== false || strpos($n, 'mastercard') !== false || strpos($n, 'amex') !== false) {
            return 'card';
        }
        if (strpos($n, 'ach') !== false || strpos($n, 'bank') !== false || strpos($n, 'eft') !== false) {
            return 'ach';
        }
        if (strpos($n, 'wire') !== false || strpos($n, 'tt') !== false || strpos($n, 'transfer') !== false) {
            return 'wire';
        }
        if (strpos($n, 'check') !== false || strpos($n, 'cheque') !== false) {
            return 'check';
        }
        if (strpos($n, 'cash') !== false) {
            return 'cash';
        }
        // Keep recognizable labels as other but still distinguishable via payment_method_name
        return 'other';
    }

    protected function departmentFromRole(?string $roleName): string
    {
        $role = strtolower((string) $roleName);
        if (strpos($role, 'e_com') !== false || strpos($role, 'ecom') !== false || strpos($role, 'e-com') !== false) {
            return 'ecommerce';
        }
        if (strpos($role, 'exhibit') !== false) {
            return 'exhibitions';
        }
        if (strpos($role, 'usa-sale') !== false || strpos($role, 'usa_sale') !== false) {
            return 'sales';
        }

        return 'sales';
    }
}
