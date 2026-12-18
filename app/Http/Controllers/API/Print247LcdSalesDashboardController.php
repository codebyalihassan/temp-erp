<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns\ApiHelpers;
use App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns\BuildsProductionTelemetry;
use App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns\BuildsShipmentTelemetry;
use App\Http\Controllers\API\Print247LcdSalesDashboard\Concerns\BuildsTelemetry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * Print247 LCD Dashboard — Sales + Production + Shipment telemetry.
 *
 * Routes (prefix /api/lcd-sales-dashboard/v1):
 *   GET /auth/check
 *   GET /telemetry              (sales)
 *   GET /production/telemetry  (production center)
 *   GET /shipment/telemetry    (TransitTrack shipment wallboard)
 *
 * Auth: Bearer LCD_SALES_DASHBOARD_API_TOKEN (middleware auth.print247_lcd_sales_dashboard)
 */
class Print247LcdSalesDashboardController extends Controller
{
    use ApiHelpers;
    use BuildsTelemetry;
    use BuildsProductionTelemetry;
    use BuildsShipmentTelemetry;

    /**
     * Token validation ping for React / Node clients.
     */
    public function authCheck(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'authenticated' => true,
                'api' => 'print247-lcd-sales-dashboard',
                'version' => 'v1',
                'timezone' => $this->businessTz(),
                'currency' => $this->currency(),
                'generated_at' => Carbon::now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
            ],
        ]);
    }

    /**
     * Full dashboard payload matching the LCD Sales Live Ops / Sales Telemetry contract.
     */
    public function telemetry(): JsonResponse
    {
        $now = Carbon::now($this->businessTz());
        $payload = $this->buildTelemetryPayload($now);

        return response()->json([
            'success' => true,
            'timestamp' => Carbon::now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
            'data' => $payload,
        ]);
    }

    /**
     * Production Center wallboard payload (facilities from DB).
     */
    public function productionTelemetry(): JsonResponse
    {
        $now = Carbon::now($this->businessTz());
        $payload = $this->buildProductionTelemetryPayload($now);

        return response()->json([
            'success' => true,
            'timestamp' => Carbon::now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
            'data' => $payload,
        ]);
    }

    /**
     * Shipment / TransitTrack wallboard payload (us_shipment_tracking).
     */
    public function shipmentTelemetry(): JsonResponse
    {
        $now = Carbon::now($this->businessTz());
        $payload = $this->buildShipmentTelemetryPayload($now);

        return response()->json([
            'success' => true,
            'source' => 'erp_live',
            'endpoint' => url('api/lcd-sales-dashboard/v1/shipment/telemetry'),
            'timestamp' => Carbon::now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
            'data' => $payload,
        ]);
    }
}
