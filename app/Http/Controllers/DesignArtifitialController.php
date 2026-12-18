<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DesignArtifitialController extends Controller
{
    public function index()
    {
        $user = User::find(Auth::id());
        $token = Str::random(40);
        $user->token_design_artifitial = $token;
        $user->save();

        $iframeUrl = 'https://packgenaidashboarddesign.vercel.app/embed-generate?' . http_build_query([
            'token' => $token,
                ]);

        return view('vendor.voyager.design-artifitial.index', compact('iframeUrl'));
    }

    public function getToken($token)
    {
        $user = User::where('token_design_artifitial', $token)->first();

        if (!$user) {
            return response()->json([
                'user_id' => null,
                'name' => null,
            ]);
        }

        return response()->json([
            'user_id' => $user->id,
            'name' => $user->name,
        ]);
    }
}
