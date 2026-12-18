<?php

namespace App;

use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Contracts\Auditable;


class Comment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function sender()
    {
        return $this->belongsTo(User::class, "sender_id");
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($comment) {
//             if ($comment->module_type == "order_form") {
//                 $module_id = $comment->module_id;
//                 $query_detail = UsCustomerOrderLatestDetails::with("main.customer","pdf","invoice_detail.pdf_main")->where("order_no",$module_id)->first();
//                 $user_ids = User::whereHas("role",function ($q){
//                     $q->whereIn("name",["admin","supervisor","accountant","dieline_supervisor"]);
//                 })->pluck("id")->toArray();
//                 $pdf = $query_detail->pdf;
//                 if($pdf && $pdf->designer_name){
//                     $user_ids[] = (int)$pdf->designer_name;
//                 }
//                 $query = $query_detail->main;
//                 if($query){
//                     $user_ids[] = $query->sale_representative_id;
//                     $customer = $query->customer;
//                     if($customer){
//                         $user_ids[] = $customer->sale_representative;
//                     }
//                 }
//                 $invoice_detail = $query_detail->invoice_detail;
//                 if($invoice_detail && $invoice_detail->pdf_main && $invoice_detail->pdf_main->designer_name){
//                     $pdf = @$invoice_detail->pdf_main;
//                     if($pdf && $pdf->designer_name){
//                         $user_ids[] = (int)$pdf->designer_name;
//                     }
//                 }
//             } else {
//                 $user = Auth::user();
//                 $user_ids = User::where("id",$user->id)->whereHas("role",function ($q){
//                     $q->whereIn("name",["admin","supervisor","accountant","dieline_supervisor"]);
//                 })->pluck("id")->toArray();
// //                dd($user_ids);
// //                $user_ids = [$user->id];
//             }
            // \Log::info($user_ids);
            // $tokens = getFCMTokensFromUserIds($user_ids);
//            dd($tokens);
//            sendFCMNotification("Comments", "New Notification From $user->name", $tokens, $comment->toArray());
        });
    }
}
