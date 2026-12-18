<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TrackingDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            abort(403);
        }

        $base = config('tracking.url');
        $token = config('tracking.token');
        $iframeUrl = null;
        if ($base && $token) {
            $iframeUrl = $base . '/?token=' . urlencode((string) $token);
        }

        return view('vendor.voyager.tracking-dashboard.index', compact('iframeUrl'));
    }
}
