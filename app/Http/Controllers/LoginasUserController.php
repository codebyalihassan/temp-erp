<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class LoginasUserController extends Controller
{
    public function index()
    {
        $user=\App\Models\User::all();
        return view('vendor.voyager.loginasuser.browse',compact('user'));
    }
    public function store(Request $request)
    {
        $usermain=Auth::user()->id;
        $user = \TCG\Voyager\Models\User::find($request->user);
        \Illuminate\Support\Facades\Session::put('usermain', $usermain);

        Cache::forget("new_auth_user");

        Auth::guard()->login($user);
        // Keep IP binding on the same machine when switching users.
        $request->session()->put('login_ip', $request->ip());

        try {
            if (function_exists('syncUserLoginSession')) {
                syncUserLoginSession($user->id, $request->session()->getId(), $request->ip(), $request->userAgent());
            }
        } catch (\Throwable $e) {
            // Session tracking must never block login-as-user.
        }

        if (checkUserRoles('dieline')) {
            return redirect('/admin/pending-dielines');
        }elseif (checkUserRoles('Designer')) {
            return redirect('/admin/pdfs');
        }elseif (checkUserRoles('networking')) {
            return redirect('/admin/imp-urls');
        }
        return redirect()->route('voyager.dashboard');
//       dd($request->all());
    }
}
