<?php

use App\Http\Controllers\API\ColorWingApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ColorWing API
| Prefix: /api/colorwing
| Controller: App\Http\Controllers\API\ColorWingApiController
| Spec: docs/COLORWING_API.md
|
| Auth: Authorization: Bearer <COLORWING_ORDER_PRICE_TOKEN>
| order-price also requires portal.colorwing.com.
|--------------------------------------------------------------------------
*/
Route::prefix('colorwing')
    ->middleware('auth.colorwing_order_price:token')
    ->controller(ColorWingApiController::class)
    ->group(function () {
        Route::post('order-price', 'orderPrice')
            ->middleware(['auth.colorwing_order_price', 'throttle:60,1']);

        Route::get('usa-order-pricing/{orderNo}', 'usaOrderPricing');
        Route::post('usa-order-pricing/{orderNo}/dynamic-jobs', 'usaOrderPricingDynamicJobs');
        Route::get('usa-order-pricing-plan/{orderNo}', 'usaOrderPricingPlan');
        Route::post('usa-order-pricing-plan/{orderNo}/dynamic-jobs', 'usaOrderPricingPlanDynamicJobs');
        Route::get('usa-order-invoice/{orderNo}', 'usaOrderInvoice');

        Route::post('order-packing-lists', 'orderPackingLists');
        Route::post('shipped-packing-lists', 'shippedPackingLists');
        Route::get('shipment-tag-orders', 'shipmentTagOrders');

        Route::get('material', 'material');
        Route::get('all_finish_print247', 'allFinishPrint247');
        Route::get('combinations/{id}/cmx-pricing-sheet', 'cmxPricingSheet');
    });
