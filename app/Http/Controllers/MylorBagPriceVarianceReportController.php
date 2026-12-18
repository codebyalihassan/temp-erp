<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MylorBagPriceVarianceReportController extends Controller
{
    private const MYLOR_DETAIL_TYPE = 2;
    private const EARTH_WELLNESS_ID = 944;
    private const JS_WHOLESALE_ID = 863;
    private const MODUS_REFERRAL_ID = 2;

    public function index(Request $request)
    {
        $fromDate = $request->input('from_date', Carbon::now()->subMonths(4)->toDateString());
        $toDate = $request->input('to_date', Carbon::now()->toDateString());
        $department = $request->input('department', 'all');

        $rows = $this->buildRows($fromDate, $toDate, $department);
        $summary = $this->buildSummary($rows);

        return view('vendor.voyager.mylor-bag-price-variance-report.browse', compact(
            'rows',
            'summary',
            'fromDate',
            'toDate',
            'department'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $fromDate = $request->input('from_date', Carbon::now()->subMonths(4)->toDateString());
        $toDate = $request->input('to_date', Carbon::now()->toDateString());
        $department = $request->input('department', 'all');

        $rows = $this->buildRows($fromDate, $toDate, $department);
        $filename = 'mylor-bag-price-variance-' . $fromDate . '-to-' . $toDate . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Detail ID',
                'Quote ID',
                'Job Date',
                'Status',
                'Department',
                'Excluded From Sales',
                'Sale Rep ID',
                'Sale Rep Name',
                'Customer ID',
                'Company Name',
                'Referral ID',
                'Referral Name',
                'Tier',
                'Qty',
                'Tier Total Price',
                'Actual Calculated Unit Price',
                'Quoted Unit Price (unit_cost)',
                'Unit Price Difference (Quoted - Actual)',
                'Variance %',
                'Direction',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['detail_id'],
                    $row['quote_id'],
                    $row['job_date'],
                    $row['status_label'],
                    $row['department'],
                    $row['excluded_from_sales'],
                    $row['sale_representative_id'],
                    $row['sale_rep_name'],
                    $row['customer_id'],
                    $row['company_name'],
                    $row['referral_id'],
                    $row['referral_name'],
                    $row['tier'],
                    $row['qty'],
                    $row['tier_total_price'],
                    $row['actual_calculated_unit_price'],
                    $row['quoted_unit_price'],
                    $row['unit_price_difference'],
                    $row['variance_percent'],
                    $row['variance_direction'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildRows(string $fromDate, string $toDate, string $department): array
    {
        $ecomIds = $this->ecommerceUserIds();
        $salesIds = $this->salesUserIds();
        $excludeIds = $this->excludedCustomerIds();

        $query = DB::table('us_customer_order_latest_details as d')
            ->join('us_customer_order_latests as q', 'q.id', '=', 'd.us_customer_order_id')
            ->leftJoin('customers as c', 'c.id', '=', 'q.customer_id')
            ->leftJoin('users as u', 'u.id', '=', 'q.sale_representative_id')
            ->leftJoin('referrals as r', 'r.id', '=', 'c.referral_id')
            ->whereBetween('q.job_date', [$fromDate, $toDate])
            ->whereIn('q.status_order', [4, 5])
            ->where('d.type', self::MYLOR_DETAIL_TYPE)
            ->whereNull('d.deleted_at')
            ->where(function ($q) use ($salesIds, $ecomIds) {
                $q->whereIn('q.sale_representative_id', $salesIds)
                    ->orWhereIn('q.sale_representative_id', $ecomIds);
            })
            ->orderBy('q.job_date')
            ->orderBy('q.id')
            ->orderBy('d.id')
            ->select([
                'd.id as detail_id',
                'q.id as quote_id',
                'q.job_date',
                'q.status_order',
                'q.sale_representative_id',
                'u.name as sale_rep_name',
                'q.customer_id',
                'c.company_name',
                'c.referral_id',
                'r.name as referral_name',
                'd.sku_qty1', 'd.sku_qty2', 'd.sku_qty3',
                'd.price1', 'd.price2', 'd.price3',
                'd.final_price1', 'd.final_price2', 'd.final_price3',
                'd.actual_cost1', 'd.actual_cost2', 'd.actual_cost3',
                'd.unit_cost1', 'd.unit_cost2', 'd.unit_cost3',
                'd.final_unit_price1', 'd.final_unit_price2', 'd.final_unit_price3',
            ]);

        $details = $query->get();
        $rows = [];

        foreach ($details as $detail) {
            $isEcom = in_array((int) $detail->sale_representative_id, $ecomIds, true);
            $isSales = in_array((int) $detail->sale_representative_id, $salesIds, true);
            $isExcluded = in_array((int) $detail->customer_id, $excludeIds, true);

            if ($isEcom) {
                $dept = 'ecommerce';
                $excludedFlag = 'no';
            } elseif ($isSales && $isExcluded) {
                $dept = 'sales_excluded';
                $excludedFlag = 'yes';
            } elseif ($isSales) {
                $dept = 'sales';
                $excludedFlag = 'no';
            } else {
                continue;
            }

            if ($department === 'sales' && $dept !== 'sales') {
                continue;
            }
            if ($department === 'ecommerce' && $dept !== 'ecommerce') {
                continue;
            }
            if ($department === 'sales_excluded' && $dept !== 'sales_excluded') {
                continue;
            }

            for ($tier = 1; $tier <= 3; $tier++) {
                $qty = $this->sumQty($detail->{'sku_qty' . $tier});
                $tierTotal = $this->toFloat($detail->{'final_price' . $tier});
                if ($tierTotal === null || $tierTotal == 0.0) {
                    $tierTotal = $this->toFloat($detail->{'price' . $tier});
                }

                $actualUnit = $this->toFloat($detail->{'actual_cost' . $tier});
                $quotedUnit = $this->toFloat($detail->{'final_unit_price' . $tier});
                if ($quotedUnit === null || $quotedUnit == 0.0) {
                    $quotedUnit = $this->toFloat($detail->{'unit_cost' . $tier});
                }

                if (
                    $qty <= 0
                    && ($actualUnit === null || $actualUnit == 0.0)
                    && ($quotedUnit === null || $quotedUnit == 0.0)
                    && ($tierTotal === null || $tierTotal == 0.0)
                ) {
                    continue;
                }

                $diff = null;
                $pct = null;
                $direction = 'n/a';

                if ($actualUnit !== null && $quotedUnit !== null && $actualUnit != 0.0) {
                    $diff = round($quotedUnit - $actualUnit, 6);
                    $pct = round((($quotedUnit - $actualUnit) / abs($actualUnit)) * 100, 4);

                    if (abs($pct) < 0.0001) {
                        $direction = 'same';
                    } elseif ($pct > 0) {
                        $direction = 'UP';
                    } else {
                        $direction = 'DOWN';
                    }
                }

                $rows[] = [
                    'detail_id' => $detail->detail_id,
                    'quote_id' => $detail->quote_id,
                    'job_date' => $detail->job_date,
                    'status_order' => $detail->status_order,
                    'status_label' => ((int) $detail->status_order === 5) ? 'Estimate' : 'Quote',
                    'department' => $dept,
                    'excluded_from_sales' => $excludedFlag,
                    'sale_representative_id' => $detail->sale_representative_id,
                    'sale_rep_name' => $detail->sale_rep_name,
                    'customer_id' => $detail->customer_id,
                    'company_name' => $detail->company_name,
                    'referral_id' => $detail->referral_id,
                    'referral_name' => $detail->referral_name,
                    'tier' => $tier,
                    'qty' => $qty,
                    'tier_total_price' => $tierTotal !== null ? round($tierTotal, 4) : null,
                    'actual_calculated_unit_price' => $actualUnit !== null ? round($actualUnit, 6) : null,
                    'quoted_unit_price' => $quotedUnit !== null ? round($quotedUnit, 6) : null,
                    'unit_price_difference' => $diff,
                    'variance_percent' => $pct,
                    'variance_direction' => $direction,
                ];
            }
        }

        return $rows;
    }

    private function buildSummary(array $rows): array
    {
        $summary = [
            'total_rows' => count($rows),
            'up' => 0,
            'down' => 0,
            'same' => 0,
            'na' => 0,
            'avg_variance_percent' => null,
        ];

        $pctSum = 0;
        $pctCount = 0;

        foreach ($rows as $row) {
            if ($row['variance_direction'] === 'UP') {
                $summary['up']++;
            } elseif ($row['variance_direction'] === 'DOWN') {
                $summary['down']++;
            } elseif ($row['variance_direction'] === 'same') {
                $summary['same']++;
            } else {
                $summary['na']++;
            }

            if ($row['variance_percent'] !== null) {
                $pctSum += $row['variance_percent'];
                $pctCount++;
            }
        }

        if ($pctCount > 0) {
            $summary['avg_variance_percent'] = round($pctSum / $pctCount, 4);
        }

        return $summary;
    }

    private function ecommerceUserIds(): array
    {
        return User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('id')->map(function ($id) {
            return (int) $id;
        })->toArray();
    }

    private function salesUserIds(): array
    {
        return User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->whereDoesntHave('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('id')->map(function ($id) {
            return (int) $id;
        })->toArray();
    }

    private function excludedCustomerIds(): array
    {
        return DB::table('customers')
            ->where(function ($q) {
                $q->whereIn('id', [self::EARTH_WELLNESS_ID, self::JS_WHOLESALE_ID])
                    ->orWhere('company_name', 'like', '%Earth Wellness%')
                    ->orWhere('company_name', 'like', 'J&S%')
                    ->orWhere('referral_id', self::MODUS_REFERRAL_ID);
            })
            ->pluck('id')
            ->unique()
            ->map(function ($id) {
                return (int) $id;
            })
            ->values()
            ->toArray();
    }

    private function sumQty($raw): float
    {
        if ($raw === null || $raw === '') {
            return 0;
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $sum = 0;
            array_walk_recursive($decoded, function ($v) use (&$sum) {
                if (is_numeric($v)) {
                    $sum += (float) $v;
                }
            });
            return $sum;
        }

        return is_numeric($raw) ? (float) $raw : 0;
    }

    private function toFloat($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }

        $decoded = json_decode($v, true);
        if (is_numeric($decoded)) {
            return (float) $decoded;
        }

        return null;
    }
}
