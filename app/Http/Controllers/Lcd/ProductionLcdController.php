<?php

namespace App\Http\Controllers\Lcd;

use App\Http\Controllers\Controller;

class ProductionLcdController extends Controller
{
    public function index()
    {
        return response()
            ->view('vendor.voyager.lcd.production', [
                'dataUrl' => route('facility-wise-orders.organogram.data', ['period' => 'this_month']),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
