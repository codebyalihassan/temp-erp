<?php

use App\Http\Controllers\Lcd\ProductionLcdController;
use App\Http\Controllers\Lcd\SalesDashboardController;
use App\Http\Controllers\Lcd\ShipmentTrackingDashboardController;
use App\Http\Controllers\Lcd\WallboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LCD Wall Display Routes
|--------------------------------------------------------------------------
| Controllers: app/Http/Controllers/Lcd
| Views: resources/views/vendor/voyager/lcd
*/

Route::get('facility-wise-orders/lcd', [ProductionLcdController::class, 'index'])
    ->name('facility-wise-orders.lcd');

Route::get('sales-dashboard', [SalesDashboardController::class, 'index'])->name('sales-dashboard');
Route::get('sales-dashboard/data', [SalesDashboardController::class, 'data'])->name('sales-dashboard.data');
Route::get('sales-dashboard/export', [SalesDashboardController::class, 'export'])->name('sales-dashboard.export');

Route::get('shipment-tracking-dashboard', [ShipmentTrackingDashboardController::class, 'index'])
    ->name('shipment-tracking-dashboard');
Route::get('shipment-tracking-dashboard/data', [ShipmentTrackingDashboardController::class, 'data'])
    ->name('shipment-tracking-dashboard.data');

Route::get('lcd-wallboard', [WallboardController::class, 'index'])->name('lcd-wallboard');
