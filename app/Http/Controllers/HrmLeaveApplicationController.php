<?php

namespace App\Http\Controllers;

use App\HrmLeaveApplication;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class HrmLeaveApplicationController extends Controller
{
    public function index()
    {
        $mainUser = Auth::user();
        $leaves = HrmLeaveApplication::with('user');
        if (!($mainUser->hasRole('admin') || $mainUser->hasRole('logistic-manager') || $mainUser->hasRole('supervisor'))) {
            $leaves = $leaves->where('user_id', $mainUser->id);
        }
        $leaves = $leaves->get();
        return view('vendor.voyager.hrm-leave-applications.browse', compact('leaves', 'mainUser'));
    }

    public function dateWiseLeaves()
    {
        $leaves = HrmLeaveApplication::with('user')->get();
        $dates = [];
        foreach ($leaves as $leave) {
            $leavedDates = $this->getDatesBetweenTwoDates($leave->from, $leave->to);
            $user_name = $leave->user->name;
            $newArray = array_fill_keys(array_keys(array_flip($leavedDates)), $user_name);
            $dates[] = $newArray;
        }
        $result = array_reduce($dates, function ($carry, $array) {
            return array_merge_recursive($carry, $array);
        }, []);
        krsort($result);
        return view('vendor.voyager.hrm-leave-applications.date-wise-leaves', compact('result'));
    }

    public function create()
    {
        $mainUser = Auth::user();
        if($mainUser->hasRole("admin") || $mainUser->biotech_employee_id){
            $leaveTypes = ['sick', 'emergency', 'other'];
            $users = User::whereNotNull('biotech_employee_id')->get();
            return view('vendor.voyager.hrm-leave-applications.create-edit', compact('users', 'leaveTypes', 'mainUser'));
        }
        return redirect()->back()->with(['message' => "You Dont access of the page", 'alert-type' => "error"]);
    }

    public function store(Request $request)
    {
        $response = $this->saveAndUpdate($request->all());
        if ($response["alert-type"] == "success") {
            return redirect("/admin/hrm-leave-applications")->with($response);
        }
        return redirect()->back()->with($response);
    }

    public function show($id)
    {
        $mainUser = Auth::user();
        $leave = HrmLeaveApplication::findOrFail($id);
        $leaveTypes = ['sick', 'emergency', 'other'];
        $users = User::whereNotNull('biotech_employee_id')->get();
        $read = true;
        return view('vendor.voyager.hrm-leave-applications.create-edit', compact('leave', 'users', 'leaveTypes', 'mainUser',"read"));
    }

    public function edit($id)
    {
        $mainUser = Auth::user();
        $leave = HrmLeaveApplication::findOrFail($id);
        $leaveTypes = ['sick', 'emergency', 'other'];
        $users = User::whereNotNull('biotech_employee_id')->get();
        return view('vendor.voyager.hrm-leave-applications.create-edit', compact('leave', 'users', 'leaveTypes', 'mainUser'));
    }

    public function update(Request $request, $id)
    {
        $response = $this->saveAndUpdate($request->all(), $id);
        if ($response["alert-type"] == "success") {
            return redirect("/admin/hrm-leave-applications")->with($response);
        }
        return redirect()->back()->with($response);
    }

    protected function getDatesBetweenTwoDates($from_date, $to_date): array
    {
        $startDate = new \DateTime($from_date);
        $endDate = new \DateTime($to_date);
        $interval = new \DateInterval('P1D');

        $period = new \DatePeriod($startDate, $interval, $endDate);

        $result = [];

        foreach ($period as $date) {

            $result[] = $date->format('Y-m-d');
        }
        $result[] = $to_date;
        return $result;
    }

    protected function saveAndUpdate($data, $id = null): array
    {
        $from = $data["from"];
        $to = $data["to"];
        $isWeekend = isWeekendInRange($from,$to);
        if($isWeekend){
            return ['message' => "Select other dates, not Saturday and Sunday", 'alert-type' => "error"];
        }
        $leaves = HrmLeaveApplication::where('user_id', $data["user_id"]);
        if ($id) {
            $leaves = $leaves->where('id', '!=', $id);
            $currentLeave = HrmLeaveApplication::find($id);
        } else {
            $currentLeave = new HrmLeaveApplication();
        }
        $leaves = $leaves->get();
        $datesForLeave = $this->getDatesBetweenTwoDates($data["from"], $data["to"]);
        foreach ($leaves as $leave) {
            $datesAlreadyLeaved = $this->getDatesBetweenTwoDates($leave->from, $leave->to);
            $matchedDates = array_intersect($datesForLeave, $datesAlreadyLeaved);
            if ($matchedDates) {
                return ['message' => "Leave for this user on $matchedDates[0] already added", 'alert-type' => "error"];
            }
        }
        $currentLeave->user_id = $data["user_id"];
        $currentLeave->type = $data["type"];
        $currentLeave->from = $data["from"];
        $currentLeave->to = $data["to"];
        $currentLeave->reason = $data["reason"];
        $currentLeave->attachment = $data["attachment"];
        $currentLeave->save();
        return ['message' => "Leave " . ($id ? 'Updated' : 'Added') . " Successfully", 'alert-type' => "success"];
    }

    public function updateStatus(Request $request, $id)
    {
        $leave = HrmLeaveApplication::find($id);
        if ($leave) {
            if ((int)$request->status) {
                $status = "Approved";
                $user = Auth::user();
                if ($user->hasRole("admin") || $user->hasRole("supervisor")) {
                    $paidLeaves = $request->paid_leaves ? json_encode($request->paid_leaves) : null;
                    $leave->paid_leaves = $paidLeaves;
                    $leave->status = 4;
                    Http::post('https://biotecherp.work/api/post_application_print247', $this->getDataForBiotech($leave));
                } elseif ($user->hasRole("logistic-manager")) {
                    $leave->status = 2;
                }
            } else {
                $status = "Rejected";
                $leave->status = 3;
            }
            $leave->save();
            return response(['status' => true, "message" => "Leave $status Successfully"]);
        }
        return response(['status' => false, "message" => "Leave Not Found"]);
    }


    function getDataForBiotech($leave)
    {
        $type = $leave->type;
        $reason = $leave->reason;
        $id = $leave->id;
        $emp_profile_id = $leave->user->biotech_employee_id;
        $allDates = $leave->dates;
        $paidLeaveDates = $leave->paid_leaves ? json_decode($leave->paid_leaves) : [];
        $unPaidLeaveDates = array_diff($allDates, $paidLeaveDates);
        $paidLeaveData = $this->getModifiedDateRanges($paidLeaveDates, $type, $reason, $id, $emp_profile_id, 1);
        $unPaidLeaveData = $this->getModifiedDateRanges($unPaidLeaveDates, $type, $reason, $id, $emp_profile_id, 0);
        return array_merge($paidLeaveData, $unPaidLeaveData);
    }

    function getModifiedDateRanges($dates, $type, $reason, $id, $emp_profile_id, $paid)
    {
        $result = [];
        $currentRange = null;
        foreach ($dates as $date) {
            if (isset($currentRange) && strtotime($date) != strtotime(end($currentRange)) + 86400) {
                $result[] = [reset($currentRange), end($currentRange)];
                $currentRange = null;
            }
            $currentRange[] = $date;
        }
        if (isset($currentRange)) {
            $result[] = [reset($currentRange), end($currentRange)];
        }
        return array_map(function ($dates) use ($type, $reason, $id, $emp_profile_id, $paid) {
            list($from, $to) = $dates;
            $totalDays = $this->totalDaysBetweenDates($dates);
            return [
                "emp_profile_id" => $emp_profile_id,
                "leave_type" => $type,
                "applied_leave_from_date" => $from,
                "applied_leave_to_date" => $to,
                "total_leave_days" => $totalDays,
                "leave_reason" => $reason,
                "print247_id" => $id,
                "paid" => $paid
            ];
        }, $result);
    }

    function totalDaysBetweenDates($dates)
    {
        $startDate = new \DateTime($dates[0]);
        $endDate = new \DateTime($dates[1]);
        return (int)(($startDate->diff($endDate))->days) + 1;
    }

}
