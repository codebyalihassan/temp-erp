<?php

namespace App\Http\Controllers\API;

use App\DashboardToken;
use App\Http\Controllers\Controller;
use App\Repositories\MobileDashboardRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Native app reports — same data as admin/reports (dashboard-print247).
 * Auth: users.mobile_token (Bearer / ?mobiletoken=) via auth.mobile_token.
 */
class MobileReportsController extends Controller
{
    public function __construct(MobileDashboardRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * GET /api/mobile-rfq/reports
     * Query: month (1-12), year, start_date (Y-m-d), end_date (Y-m-d)
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Not authenticated',
            ], 401);
        }

        $month = (int) $request->input('month', (int) date('n'));
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }

        $year = (int) $request->input('year', (int) date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        if (!$startDate || !$endDate) {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $isCurrentMonth = ((int) date('n') === $month) && ((int) date('Y') === $year);
            $endDate = $isCurrentMonth
                ? date('Y-m-d')
                : date('Y-m-t', strtotime($startDate));
        }

        // Repository methods resolve the user via DashboardToken
        $token = DashboardToken::create([
            'user_id' => $user->id,
            'token' => random_int(1000000000, 9999999999),
        ])->token;

        $base = ['token' => (string) $token];

        try {
            $queriesCount = json_decode(
                $this->repo->getNoOfQuries(array_merge($base, ['month' => $month])),
                true
            ) ?: [];

            $dueInvoices = json_decode(
                $this->repo->getDueInvoices(array_merge($base, [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ])),
                true
            ) ?: [];

            $queriesStatus = json_decode(
                $this->repo->getQueryInfo(array_merge($base, ['month' => $month])),
                true
            ) ?: [];

            $invoiceAnalytics = json_decode(
                $this->repo->getInvoiceAnalysis(array_merge($base, ['year' => $year])),
                true
            ) ?: [];

            $saleAnalytics = json_decode(
                $this->repo->getSaleAnalysis(array_merge($base, ['year' => $year])),
                true
            ) ?: [];
        } catch (\Throwable $e) {
            \Log::error('[mobile-rfq/reports] ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to load reports: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'year' => $year,
                'month' => $month,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'queries_count' => $queriesCount,
                'due_invoices' => $dueInvoices,
                'queries_status' => $queriesStatus,
                'invoice_analytics' => $invoiceAnalytics,
                'sale_analytics' => $saleAnalytics,
            ],
        ]);
    }
}
