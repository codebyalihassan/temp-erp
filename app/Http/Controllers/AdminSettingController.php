<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use Illuminate\Http\Request;
use App\Verify;
class AdminSettingController extends Controller
{
    public function updateAdminSettings(Request $request,$setting_name,$status){
        $setting = AdminSetting::where("name",$setting_name)->first();
        if($setting){
            $setting->status = $status;
            $setting->save();
        }
        return 1;
    }
}
