<?php

namespace App\Http\Controllers;

use App\HrmLeaveApplication;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveApprovalController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if($user->hasRole('admin') || $user->hasRole('logistic-manager') || $user->hasRole('supervisor')){
            $leaves = HrmLeaveApplication::with('user')->where("status","!=",4)->get();
            return view('vendor.voyager.leave_approval.browse', compact('leaves'));
        }
        abort(404);


    }

    public function show($id)
    {
        $mainUser = Auth::user();
        $leaveTypes = ['sick', 'emergency', 'other'];
        $users = User::where('biotech_employee_id', '!=', null)->get();
        $leave = HrmLeaveApplication::find($id);
        $showPaidLeaves = ($mainUser->hasRole("admin") || $mainUser->hasRole("supervisor"));
        $showActionButtons = !in_array($leave->status,[3,4]);
        return view('vendor.voyager.leave_approval.read', compact('leave', 'users', 'mainUser', 'leaveTypes','showPaidLeaves','showActionButtons'));


    }

}
