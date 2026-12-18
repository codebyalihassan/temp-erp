<?php

namespace App\Console\Commands;

use App\Models\CustomerReportCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GenerateCustomerReportCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:generate-customer-report-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and cache customer report data for faster loading';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        set_time_limit(0);

        $today = Carbon::now()->format('Y-m-d');
        $last2MonthsDate = Carbon::now()->subMonths(2)->startOfDay()->format('Y-m-d');

        $startDate = Carbon::now()->subDays(300)->startOfDay();
        $endDate = Carbon::now();

        $datesToProcess = [];
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            $datesToProcess[] = $currentDate->format('Y-m-d');
            $currentDate->addDay();
        }

        $totalDates = count($datesToProcess);
        $this->info("Caching reports DATE-WISE (each individual date saved separately)");
        $this->info("Daily update: Processing last 2 months of records");
        $this->info("Total dates to process: {$totalDates} (from {$last2MonthsDate} to {$today})");

        $totalProcessed = 0;
        $addedCount = 0;
        $skippedCount = 0;

        foreach ($datesToProcess as $index => $reportDate) {
            $this->info("Processing date: {$reportDate} (" . ($index + 1) . "/{$totalDates})...");

            $rows = $this->buildCacheRowsForDate($reportDate);

            $toUpsert = [];
            foreach ($rows as $customerId => $row) {
                $totalProcessed++;
                $revenue = $row['revenue'];
                $sales = $row['sales'];
                $totalOrders = $row['total_orders'];
                $totalQuotedProducts = $row['total_quoted_products'];

                if ($revenue > 0 || $sales > 0 || $totalOrders > 0 || $totalQuotedProducts > 0) {
                    $toUpsert[] = [
                        'customer_id' => $customerId,
                        'report_date' => $reportDate,
                        'revenue' => $revenue,
                        'sales' => $sales,
                        'total_orders' => $totalOrders,
                        'total_quoted_products' => $totalQuotedProducts,
                        'has_payment' => $revenue > 0 ? 1 : 0,
                        'has_quote' => $row['has_quote'] ? 1 : 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $addedCount++;
                } else {
                    $skippedCount++;
                }
            }

            foreach (array_chunk($toUpsert, 500) as $chunk) {
                CustomerReportCache::upsert(
                    $chunk,
                    ['customer_id', 'report_date'],
                    ['revenue', 'sales', 'total_orders', 'total_quoted_products', 'has_payment', 'has_quote', 'updated_at']
                );
            }

            $this->info("Completed date: {$reportDate} — rows upserted: " . count($toUpsert));
        }

        $this->info("\n✅ Cache generation completed!");
        $this->info("Total processed (customer-date checks): {$totalProcessed}");
        $this->info("Added to cache: {$addedCount} records (with actual data)");
        $this->info("Skipped: {$skippedCount} records (all zeros - no data)");

        return 0;
    }

    /**
     * @return array<int, array{revenue: float|int, sales: float|int, total_orders: int, total_quoted_products: int, has_quote: bool}>
     */
    private function buildCacheRowsForDate(string $reportDate): array
    {
        $merged = [];

        $add = function (int $customerId, array $patch) use (&$merged) {
            if (! isset($merged[$customerId])) {
                $merged[$customerId] = [
                    'revenue' => 0,
                    'sales' => 0,
                    'total_orders' => 0,
                    'total_quoted_products' => 0,
                    'has_quote' => false,
                ];
            }
            $merged[$customerId] = array_merge($merged[$customerId], $patch);
        };

        // Revenue: payment heads on this date, excluding heads tied (via details) to invoices with status = 1
        $revenueRows = DB::table('invoice_payment_heads as iph')
            ->join('customers as c', 'c.id', '=', 'iph.customer_id')
            ->whereNull('iph.deleted_at')
            ->whereDate('c.created_at', '<=', $reportDate)
            ->whereDate('iph.date', $reportDate)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw('1'))
                    ->from('us_customer_account_payment_status_detail as d')
                    ->join('invoices as inv', 'inv.id', '=', 'd.invoice_id')
                    ->whereColumn('d.payment_head_id', 'iph.id')
                    ->where('inv.status', 1)
                    ->whereNull('d.deleted_at')
                    ->whereNull('inv.deleted_at');
            })
            ->groupBy('iph.customer_id')
            ->select('iph.customer_id', DB::raw('SUM(iph.total_amount) as revenue'))
            ->get();

        foreach ($revenueRows as $r) {
            $add((int) $r->customer_id, ['revenue' => (float) $r->revenue]);
        }

        // Sales: invoice totals (once per invoice) where an invoice line links to an order with new_status = 3
        $salesRows = DB::select(
            'SELECT t.customer_id, SUM(t.total) AS sales
            FROM (
                SELECT i.customer_id, i.id, MAX(i.total) AS total
                FROM invoices i
                INNER JOIN customers c ON c.id = i.customer_id AND DATE(c.created_at) <= ?
                INNER JOIN invoice_details idet ON idet.invoice_id = i.id AND idet.status = 1
                INNER JOIN us_customer_order uco ON uco.invoice_detail_id = idet.id AND uco.new_status = 3 AND uco.deleted_at IS NULL
                WHERE i.deleted_at IS NULL AND DATE(i.created_at) = ?
                GROUP BY i.customer_id, i.id
            ) t
            GROUP BY t.customer_id',
            [$reportDate, $reportDate]
        );

        foreach ($salesRows as $r) {
            $add((int) $r->customer_id, ['sales' => (float) $r->sales]);
        }

        $orderRows = DB::table('us_customer_order as uco')
            ->join('customers as c', 'c.id', '=', 'uco.customer_id')
            ->whereNull('uco.deleted_at')
            ->whereDate('c.created_at', '<=', $reportDate)
            ->whereDate('uco.job_date', $reportDate)
            ->where('uco.new_status', 3)
            ->groupBy('uco.customer_id')
            ->select('uco.customer_id', DB::raw('COUNT(*) as cnt'))
            ->get();

        foreach ($orderRows as $r) {
            $add((int) $r->customer_id, ['total_orders' => (int) $r->cnt]);
        }

        // Quoted products: count detail rows for RFQs dated this day
        $quoteDetailRows = DB::table('us_customer_order_latests as l')
            ->join('customers as c', 'c.id', '=', 'l.customer_id')
            ->join('us_customer_order_latest_details as d', 'd.us_customer_order_id', '=', 'l.id')
            ->whereIn('l.status_order', [4, 5])
            ->whereNull('d.deleted_at')
            ->whereDate('c.created_at', '<=', $reportDate)
            ->where(function ($q) use ($reportDate) {
                $q->whereDate('l.quote_date', $reportDate)
                    ->orWhere(function ($q2) use ($reportDate) {
                        $q2->whereNull('l.quote_date')->whereDate('l.created_at', $reportDate);
                    });
            })
            ->groupBy('l.customer_id')
            ->select('l.customer_id', DB::raw('COUNT(d.id) as cnt'))
            ->get();

        foreach ($quoteDetailRows as $r) {
            $add((int) $r->customer_id, ['total_quoted_products' => (int) $r->cnt]);
        }

        // has_quote: any matching quote header (even if zero detail lines — matches prior pluck-based check)
        $quoteHeaderRows = DB::table('us_customer_order_latests as l')
            ->join('customers as c', 'c.id', '=', 'l.customer_id')
            ->whereIn('l.status_order', [4, 5])
            ->whereDate('c.created_at', '<=', $reportDate)
            ->where(function ($q) use ($reportDate) {
                $q->whereDate('l.quote_date', $reportDate)
                    ->orWhere(function ($q2) use ($reportDate) {
                        $q2->whereNull('l.quote_date')->whereDate('l.created_at', $reportDate);
                    });
            })
            ->groupBy('l.customer_id')
            ->select('l.customer_id', DB::raw('COUNT(*) as cnt'))
            ->get();

        foreach ($quoteHeaderRows as $r) {
            if ((int) $r->cnt > 0) {
                $add((int) $r->customer_id, ['has_quote' => true]);
            }
        }

        return $merged;
    }
}
