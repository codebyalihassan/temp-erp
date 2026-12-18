<?php

namespace App\Http\Controllers\API;

use App\FinishingOption;
use App\Http\Controllers\CombinationCmPricingSheetController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ShipmentTagController;
use App\Models\UsOrderMaterial;
use App\Services\ColorwingPackingListShipNotifyService;
use Illuminate\Http\Request;

class ColorWingApiController extends Controller
{
    public function orderPrice(Request $request)
    {
        return app(ColorWingOrderPriceController::class)->show($request);
    }

    public function usaOrderPricing(Request $request, $orderNo)
    {
        return app(UsaOrderPricingController::class)->calculate($request, $orderNo);
    }

    public function usaOrderPricingDynamicJobs(Request $request, $orderNo)
    {
        return app(UsaOrderPricingController::class)->calculateWithDynamicJobs($request, $orderNo);
    }

    public function usaOrderPricingPlan(Request $request, $orderNo)
    {
        return app(UsaOrderPricingController::class)->plan($request, $orderNo);
    }

    public function usaOrderPricingPlanDynamicJobs(Request $request, $orderNo)
    {
        return app(UsaOrderPricingController::class)->planWithDynamicJobs($request, $orderNo);
    }

    public function usaOrderInvoice(Request $request, $orderNo)
    {
        return app(UsaOrderPricingController::class)->invoice($request, $orderNo);
    }

    public function orderPackingLists(Request $request)
    {
        return app(UsOrderPackingListController::class)->store($request);
    }

    public function shipmentTagOrders(Request $request)
    {
        return app(ShipmentTagController::class)->shipmentTagOrdersForAPIs($request);
    }

    public function material()
    {
        return UsOrderMaterial::where('active', 1)->get();
    }

    public function allFinishPrint247()
    {
        return response()->json(FinishingOption::with('attribute')->get());
    }

    public function cmxPricingSheet(Request $request, $id)
    {
        return app(CombinationCmPricingSheetController::class)->showApi($request, $id);
    }

    /**
     * Which packing list IDs are already shipped (tracking / pickup).
     * POST body: { ids: [1,2,3] }
     */
    public function shippedPackingLists(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
            $ids = array_filter(array_map('intval', explode(',', (string) $ids)));
        }

        $shipped = app(ColorwingPackingListShipNotifyService::class)->shippedIdsAmong($ids);

        return response()->json([
            'status' => 'success',
            'shipped_ids' => $shipped,
        ]);
    }
}
