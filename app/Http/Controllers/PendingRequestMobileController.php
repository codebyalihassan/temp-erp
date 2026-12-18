<?php

namespace App\Http\Controllers;

use App\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobile WebView — Entity Requests approve-only.
 * Create / edit / upload stay on /admin/pending-requests.
 */
class PendingRequestMobileController extends PendingRequestController
{
    public function index()
    {
        $pendingRequests = new PendingRequest();
        if (!Auth::user() || !Auth::user()->can('browse', $pendingRequests)) {
            abort(403, 'Unauthorized');
        }

        $user = Auth::user();
        $baseUrl = url('/pending-requests-mobile');

        return view('vendor.voyager.pending-requests-mobile.browse', compact('user', 'baseUrl'));
    }

    public function getDataTables(Request $request)
    {
        $request->merge(['mobile' => 1]);
        return parent::getDataTables($request);
    }

    public function show($id)
    {
        return parent::show($id);
    }

    public function statusChange(Request $request, $id)
    {
        return parent::statusChange($request, $id);
    }
}
