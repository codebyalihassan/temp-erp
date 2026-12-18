<?php

namespace App\Http\Controllers;

use App\Referral;
use App\ReferralTransaction;
use App\ReferralCommissionLog;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Auth;

class ReferralTransactionController extends Controller
{
    public function index(Request $request){
        return redirect(url("admin/referrals"));

    }
    public function getData(Request $request){
    }
    public function update(Request $request,$id){
        
                return response()->json(["status" => "error", "message" => ""], 500);
    }
    public function destroy(Request $request,$id){
    }
}
