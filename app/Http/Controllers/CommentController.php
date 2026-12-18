<?php

namespace App\Http\Controllers;

use App\Comment;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\Pdf;
use App\Services\Zoho\ZohoEstimateService;
use App\Services\Zoho\ZohoProjectService;
use App\Traits\CommercialOrderTrait;
use App\UserSessionFcmToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function PHPUnit\Framework\returnArgument;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('voyager.us-customer-order-latests.index');
    }

    public function store(Request $request)
    {
//        return response(['message' => "Comment Are in under Maintenance", 'status' => 'error']);
        $comment = new Comment();

        $comment->message = $request->message;
        $comment->module_id = $request->module_id;
        $comment->module_type = $request->module_type;
        $comment->sender_id = $request->sender_id ?? Auth::user()->id;
        $comment->file_type = $request->file_type;
//        $comment->message_type = $request->message_type ?? "text";
        $comment->url = $request->url;
        $comment->file_name = $request->file_name;
        $comment->save();

        return response(['message' => "Record Submitted Successfully", 'status' => 'success']);
    }

    public function addDeviceTokenForListener(Request $request)
    {
        $user = Auth::user();
        if (in_array($user->id, [18, 19])) {
            return ["status" => "error", "message" => "Device Token Not Updated"];
        }
        $session_id = session()->getId();
        $tokenFound = UserSessionFcmToken::where("fcm_token", $request->device_token)->where("user_id", $user->id)->first();
        if (!$tokenFound) {
            $tokenRecord = UserSessionFcmToken::where("user_id", $user->id)->where("session_id", $session_id)->first();
            if (!$tokenRecord) {
                $tokenRecord = new UserSessionFcmToken();
                $tokenRecord->user_id = $user->id;
                $tokenRecord->session_id = $session_id;
            }
            $tokenRecord->fcm_token = $request->device_token;
            $tokenRecord->save();
        }
        return ["status" => "success", "message" => "Device Token Updated Successfully"];
    }

    public function getOrderFormChat($orderForm)
    {
        if (strpos($orderForm, ',') !== false) {
            $orderForms = explode(",", $orderForm);
        } else {
            $orderForms = [$orderForm];
        }
        $comments = Comment::where("module_type", "order_form")->whereIn("module_id", $orderForms)->get();
        return view("vendor.voyager.query-chat", compact('comments'))->render();
    }

}
