<?php

namespace App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

trait ApiHelpers
{
    protected function businessTz(): string
    {
        return config('print247_lcd_sales_dashboard.timezone', 'America/Chicago');
    }

    protected function currency(): string
    {
        return config('print247_lcd_sales_dashboard.currency', 'USD');
    }

    protected function monthlyTarget(): float
    {
        return (float) config('print247_lcd_sales_dashboard.monthly_target', 2000000);
    }

    protected function dailyTarget(): float
    {
        return (float) config('print247_lcd_sales_dashboard.daily_target', 80000);
    }

    protected function excludedCustomerIds(): array
    {
        return config('print247_lcd_sales_dashboard.excluded_customer_ids', []);
    }

    protected function excludedRepIds(): array
    {
        return config('print247_lcd_sales_dashboard.excluded_rep_ids', []);
    }

    protected function money($value): float
    {
        return round((float) $value, 2);
    }

    protected function formatUsd($value, int $decimals = 0): string
    {
        return '$' . number_format((float) $value, $decimals, '.', ',');
    }

    protected function formatUsdCompact($value): string
    {
        $n = (float) $value;
        if (abs($n) >= 1000000) {
            return '$' . rtrim(rtrim(number_format($n / 1000000, 1, '.', ''), '0'), '.') . 'M';
        }
        if (abs($n) >= 1000) {
            return '$' . rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.') . 'k';
        }

        return $this->formatUsd($n, 0);
    }

    protected function formatSignedPct(?float $pct): string
    {
        if ($pct === null) {
            return '0%';
        }
        $sign = $pct > 0 ? '+' : '';

        return $sign . number_format($pct, 1) . '%';
    }

    /** MoM / DoD % — matches LCD SalesDashboardController change_pct rules. */
    protected function pctChange(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.00001) {
            if (abs($current) < 0.00001) {
                return 0.0;
            }

            return $current > 0 ? 100.0 : -100.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    protected function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'NA';
    }

    protected function agentBadge(int $rank): string
    {
        return [1 => 'Gold', 2 => 'Silver', 3 => 'Bronze'][$rank] ?? '';
    }

    protected function relativeTime(?Carbon $at, Carbon $now): string
    {
        if (!$at) {
            return '';
        }

        $seconds = $at->diffInSeconds($now);
        if ($seconds < 45) {
            return 'Just now';
        }
        if ($seconds < 3600) {
            $mins = max(1, (int) floor($seconds / 60));

            return $mins . ' min' . ($mins === 1 ? '' : 's') . ' ago';
        }
        if ($seconds < 86400) {
            $hours = (int) floor($seconds / 3600);

            return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
        }

        return $at->diffForHumans($now);
    }

    /** Eligible invoice set — same as CEO / mobile getInvoiceAnalysis. */
    protected function eligibleInvoiceQuery()
    {
        $q = DB::table('invoices as i')
            ->whereNull('i.delete_status')
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            });

        if ($this->excludedCustomerIds()) {
            $q->where(function ($w) {
                $w->whereNull('i.customer_id')
                    ->orWhereNotIn('i.customer_id', $this->excludedCustomerIds());
            });
        }

        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('i.sale_rep')
                    ->orWhereNotIn('i.sale_rep', $this->excludedRepIds());
            });
        }

        return $q;
    }

    /**
     * Drop unpaid manual invoices from "sale" totals.
     * Manual stays only if payment_status is partial/paid OR any row in
     * us_customer_account_payment_status_detail.
     */
    protected function applyExcludeUnpaidManual($q)
    {
        return $q->where(function ($w) {
            $w->whereNull('i.po_num')
                ->orWhere('i.po_num', '!=', 'manual')
                ->orWhereIn('i.payment_status', [1, 2])
                ->orWhereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('us_customer_account_payment_status_detail as psd')
                        ->whereColumn('psd.invoice_id', 'i.id')
                        ->whereNull('psd.deleted_at')
                        ->where('psd.amount', '>', 0);
                });
        });
    }

    /** @return array{amount: float, invoice_count: int} */
    protected function invoicedBetween(Carbon $start, Carbon $end, bool $excludeUnpaidManual = false): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();

        $q = $this->eligibleInvoiceQuery();
        if ($excludeUnpaidManual) {
            $this->applyExcludeUnpaidManual($q);
        }

        if ($start->day === 1
            && $end->isSameMonth($start)
            && (int) $end->day === (int) $start->daysInMonth
        ) {
            $q->whereYear('i.created_at', (int) $start->year)
                ->whereMonth('i.created_at', (int) $start->month);
        } else {
            $q->whereRaw('DATE(i.created_at) >= ?', [$from])
                ->whereRaw('DATE(i.created_at) <= ?', [$to]);
        }

        $row = $q->selectRaw('COALESCE(SUM(i.total), 0) as amount, COUNT(*) as invoice_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'invoice_count' => (int) ($row->invoice_count ?? 0),
        ];
    }

    /**
     * Payments received on calendar day(s) — same as LCD SalesDashboardController::receivedOnDay.
     * Uses DATE(COALESCE(date, created_at)) so null date rows still count.
     */
    protected function cashByPaymentDate(Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = $end->toDateString();

        $q = DB::table('invoice_payment_heads as h')
            ->whereNull('h.deleted_at')
            ->whereRaw('DATE(COALESCE(h.date, h.created_at)) >= ?', [$from])
            ->whereRaw('DATE(COALESCE(h.date, h.created_at)) <= ?', [$to]);

        // Match LCD wallboard payments: do not filter test customers on payment heads
        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('h.sale_rep')
                    ->orWhereNotIn('h.sale_rep', $this->excludedRepIds());
            });
        }

        $row = $q->selectRaw('COALESCE(SUM(h.total_amount), 0) as amount, COUNT(*) as payment_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'payment_count' => (int) ($row->payment_count ?? 0),
        ];
    }

    /**
     * Payments by commission month (YYYY-MM) — same as getSaleAnalysis / LCD monthly_revenue.
     */
    protected function cashByCommissionMonths(array $months): array
    {
        if (empty($months)) {
            return ['amount' => 0.0, 'payment_count' => 0];
        }

        $q = DB::table('invoice_payment_heads as h')
            ->whereNull('h.deleted_at')
            ->whereIn('h.commision_month', $months);

        if ($this->excludedRepIds()) {
            $q->where(function ($w) {
                $w->whereNull('h.sale_rep')
                    ->orWhereNotIn('h.sale_rep', $this->excludedRepIds());
            });
        }

        $row = $q->selectRaw('COALESCE(SUM(h.total_amount), 0) as amount, COUNT(*) as payment_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'payment_count' => (int) ($row->payment_count ?? 0),
        ];
    }

    protected function commissionMonthsBetween(string $startDate, string $endDate): array
    {
        try {
            $start = Carbon::createFromFormat('Y-m-d', $startDate)->startOfMonth();
            $end = Carbon::createFromFormat('Y-m-d', $endDate)->startOfMonth();
        } catch (\Exception $e) {
            return [];
        }

        $months = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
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


    // --- Production Center helpers (hubs from `facilities` table) ---

    /**
     * Active facilities from DB + overflow third_party bucket.
     */
    protected function hubDefinitions(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $palette = ['#c084fc', '#818cf8', '#38bdf8', '#34d399', '#fbbf24', '#f472b6', '#f43f5e', '#06b6d4'];
        $hubs = [];
        $i = 0;

        $facilities = \App\Models\Facility::query()
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'region', 'sort_order']);

        foreach ($facilities as $facility) {
            $slug = $this->facilitySlug($facility);
            $meta = $this->facilityRegionMeta($facility);
            $hubs[] = [
                'id' => $slug,
                'chartKey' => $this->facilityChartKey($slug),
                'name' => $this->facilityDisplayName($facility->name),
                'country' => $meta['country'],
                'flag' => $meta['flag'],
                'color' => $palette[$i % count($palette)],
                'activeBadge' => $meta['activeBadge'],
                'facilityId' => (int) $facility->id,
                'isFallback' => false,
            ];
            $i++;
        }

        return $cached = $hubs;
    }

    protected function facilitySlug($facility): string
    {
        $code = strtolower(trim((string) ($facility->code ?? '')));
        if ($code !== '') {
            $slug = preg_replace('/[^a-z0-9]+/', '_', $code);

            return $slug !== '' ? trim($slug, '_') : ('facility_' . $facility->id);
        }

        $name = strtolower(trim($this->facilityDisplayName($facility->name ?? '')));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $name);

        return $slug !== '' ? trim($slug, '_') : ('facility_' . $facility->id);
    }

    protected function facilityChartKey(string $slug): string
    {
        if ($slug === 'third_party' || $slug === 'third-party') {
            return 'thirdParty';
        }

        return lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $slug))));
    }

    protected function facilityRegionMeta($facility): array
    {
        $name = strtolower(trim((string) ($facility->name ?? '')));
        $region = strtolower(trim((string) ($facility->region ?? '')));
        $code = strtolower(trim((string) ($facility->code ?? '')));
        $haystack = $name . ' ' . $code . ' ' . $region;

        if (strpos($haystack, 'third') !== false || strpos($haystack, '3rd') !== false
            || in_array($region, ['third_party', 'third-party', 'third party', 'other', 'others'], true)) {
            return [
                'country' => '3rd Party',
                'flag' => "\u{1F310}",
                'activeBadge' => 'Overflow',
            ];
        }

        if (in_array($region, ['usa', 'us', 'united states', 'america'], true)
            || strpos($haystack, 'westcott') !== false
            || strpos($haystack, 'colorwing') !== false) {
            return [
                'country' => 'USA',
                'flag' => "\u{1F1FA}\u{1F1F8}",
                'activeBadge' => 'USA Hub',
            ];
        }

        if (in_array($region, ['china', 'cn', 'prc'], true)
            || strpos($haystack, 'shenzhen') !== false
            || strpos($haystack, 'wenzhou') !== false) {
            return [
                'country' => 'China',
                'flag' => "\u{1F1E8}\u{1F1F3}",
                'activeBadge' => 'Active Hub',
            ];
        }

        return [
            'country' => $region !== '' ? ucfirst($region) : 'Facility',
            'flag' => "\u{1F3ED}",
            'activeBadge' => 'Active Hub',
        ];
    }

    /** Resolve hub id for an order via facility_id (DB only). */
    protected function resolveHubId($facility, ?int $facilityId = null): ?string
    {
        $id = $facilityId ?? (int) (optional($facility)->id ?? 0);
        if ($id > 0) {
            foreach ($this->hubDefinitions() as $hub) {
                if (!empty($hub['facilityId']) && (int) $hub['facilityId'] === $id) {
                    return (string) $hub['id'];
                }
            }
        }

        return null;
    }

    protected function statusMixDefinitions(): array
    {
        return [
            ['key' => 3, 'name' => 'Delivered', 'color' => '#34d399'],
            ['key' => 0, 'name' => 'In Production', 'color' => '#c084fc'],
            ['key' => 2, 'name' => 'In Transit', 'color' => '#38bdf8'],
            ['key' => 1, 'name' => 'Packing List Created', 'color' => '#fbbf24'],
            ['key' => 4, 'name' => 'Partial Delivered', 'color' => '#f43f5e'],
        ];
    }

    protected function productColors(): array
    {
        return ['#c084fc', '#818cf8', '#38bdf8', '#34d399', '#fbbf24'];
    }

    protected function formatWeightKg($value): string
    {
        return number_format((float) $value, 2, '.', ',') . ' kg';
    }

    protected function facilityDisplayName(?string $name): string
    {
        $clean = trim((string) $name);
        $clean = preg_replace('/\s*\([^)]*\)/', '', $clean);

        return trim(preg_replace('/\s+/', ' ', (string) $clean));
    }

    protected function orderSaleAmount($order): float
    {
        $detail = $order->inv_detail;
        if (!$detail) {
            return 0.0;
        }

        $line = is_numeric($detail->line_total) ? (float) $detail->line_total : 0.0;
        if ($line <= 0 && is_numeric($detail->unit_quantity) && is_numeric($detail->unit_price)) {
            $line = (float) $detail->unit_quantity * (float) $detail->unit_price;
        }

        $shipping = is_numeric($detail->shipping ?? null) ? (float) $detail->shipping : 0.0;

        return round(max(0, $line + $shipping), 2);
    }

    protected function orderWeightKg($order): float
    {
        if ((int) ($order->image ?? 0) === 166) {
            $qty = $this->orderQty($order->customer_qty ?? null);
            if ($qty <= 0) {
                $qty = $this->orderQty($order->sku_qty ?? null);
            }

            return round(max(0, ($qty * 1.3) / 1000), 2);
        }

        $weight = is_numeric($order->weight ?? null) ? (float) $order->weight : 0.0;

        return round(max(0, $weight), 2);
    }

    protected function orderQty($skuQty): int
    {
        if (is_array($skuQty)) {
            return (int) array_sum($skuQty);
        }
        if (is_numeric($skuQty)) {
            return (int) $skuQty;
        }
        $decoded = json_decode((string) $skuQty, true);
        if (is_array($decoded)) {
            return (int) array_sum($decoded);
        }

        return (int) $skuQty;
    }

    protected function orderCategoryName($order): string
    {
        $type = trim((string) ($order->production_type_name ?: ''));

        return $type !== '' ? $type : 'Others';
    }

    protected function hubStatusLabel(string $hubId, int $orders, int $share, ?string $country = null): string
    {
        if ($orders <= 0) {
            return 'Standby';
        }

        $id = strtolower($hubId);
        $country = strtolower((string) $country);

        if (strpos($id, 'colorwing') !== false) {
            return 'Express SLA';
        }
        if (strpos($id, 'westcott') !== false) {
            return 'Rigid Packaging';
        }
        if ($hubId === 'third_party' || $country === '3rd party') {
            return 'Overflow';
        }

        if ($share >= 45) {
            return 'High Load (' . min(99, 70 + (int) round($share * 0.4)) . '% Cap)';
        }
        if ($share >= 20) {
            return 'Optimal (' . min(90, 50 + (int) round($share * 0.5)) . '% Cap)';
        }

        return 'Available Capacity';
    }
}