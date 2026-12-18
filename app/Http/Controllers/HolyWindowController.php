<?php

namespace App\Http\Controllers;

use App\Services\HolyWindowGate;
use Illuminate\Http\Request;

/**
 * Optional one-shot debug/status endpoint (NOT used by the ERP UI on a timer).
 * The live gate is HolyWindowGate::state() at page render — zero polling.
 */
class HolyWindowController extends Controller
{
    public function status(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([
                'show' => false,
                'url' => null,
                'error' => 'UNAUTHORIZED',
                'message' => 'Authentication required.',
            ], 403);
        }

        $state = HolyWindowGate::state($request);

        return response()->json([
            'show' => !empty($state['show_now']),
            'embed' => !empty($state['embed']),
            'url' => !empty($state['show_now']) ? $state['url'] : null,
            'client_ip' => $state['client_ip'],
            'ip_allowed' => $state['ip_allowed'],
            'holy_screen' => $state['holy_screen'],
            'timezone' => $state['timezone'],
            'server_now_pkt' => $state['server_now_pkt'],
            'window_start_pkt' => $state['window_start_pkt'],
            'window_end_pkt' => $state['window_end_pkt'],
            'ends_at_unix' => $state['ends_unix'],
            'start_unix' => $state['start_unix'],
            'remaining_seconds' => $state['remaining_seconds'],
            'seconds_until_start' => $state['seconds_until_start'],
            'server_unix' => $state['server_unix'],
            'note' => 'UI does not poll this endpoint. Requires users.holy_screen=1. Gate is once per page render.',
        ]);
    }
}
