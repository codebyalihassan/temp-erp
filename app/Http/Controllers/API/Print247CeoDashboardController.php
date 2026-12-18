<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\ApiHelpers;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesCustomers;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesInvoices;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesLeads;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesOrders;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesOverview;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesPayments;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesQuotes;
use App\Http\Controllers\API\Print247CeoDashboard\Concerns\HandlesReps;

/**
 * Print247 CEO Dashboard — dedicated read-only API controller.
 *
 * Routes (prefix /api/dashboard/v1):
 *   GET /auth/check
 *   GET /overview
 *   GET /reps
 *   GET /customers
 *   GET /leads
 *   GET /quotes
 *   GET /quotes/{id}/events
 *   GET /orders
 *   GET /invoices
 *   GET /invoices/{id}
 *   GET /payments
 *
 * Auth: Bearer DASHBOARD_API_TOKEN (middleware auth.print247_ceo_dashboard)
 * Docs: docs/CEO_DASHBOARD_API.md
 */
class Print247CeoDashboardController extends Controller
{
    use ApiHelpers;
    use HandlesOverview;
    use HandlesReps;
    use HandlesCustomers;
    use HandlesLeads;
    use HandlesQuotes;
    use HandlesOrders;
    use HandlesInvoices;
    use HandlesPayments;

    /**
     * Token validation ping for React / Node clients.
     * If this returns 200, Authorization Bearer token is valid.
     */
    public function authCheck()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'authenticated' => true,
                'api' => 'print247-ceo-dashboard',
                'version' => 'v1',
                'timezone' => $this->businessTz(),
                'currency' => $this->currency(),
                'generated_at' => \Carbon\Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),
            ],
        ]);
    }
}
