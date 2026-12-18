<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ZohoController extends Controller
{
    public function webhook(Request $request)
    {
        \Log::info("Zoho Webhook");
        \Log::info($request->all());
        return response()->json(['message' => 'Webhook received']);
    }
}
