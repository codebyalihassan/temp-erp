<?php

namespace App\Http\Controllers\Lcd;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WallboardController extends Controller
{
    /** Seconds each LCD screen stays visible before rotating. */
    public const ROTATE_SECONDS = 45;

    public function index(Request $request)
    {
        $screens = [
            [
                'key' => 'production',
                'label' => 'Production',
                'url' => route('facility-wise-orders.lcd', ['marquee' => 0]),
            ],
            [
                'key' => 'sales',
                'label' => 'Sales',
                'url' => route('sales-dashboard', ['marquee' => 0]),
            ],
            [
                'key' => 'shipment',
                'label' => 'Shipment',
                'url' => route('shipment-tracking-dashboard', ['marquee' => 0]),
            ],
        ];

        $start = (int) $request->get('start', 0);
        if ($start < 0 || $start >= count($screens)) {
            $start = 0;
        }

        return response()
            ->view('vendor.voyager.lcd.wallboard', [
                'screens' => $screens,
                'rotateSeconds' => self::ROTATE_SECONDS,
                'startIndex' => $start,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
