<?php

namespace App\Models;

use App\Referral;
use App\ReferralCommissionLog;
use App\ReferralTransaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class UsCustomerAccountPaymentStatusDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes, HasFactory;
    protected $table='us_customer_account_payment_status_detail';

    public function invoice(){
        return $this->belongsTo(Invoice::class,'invoice_id','id');
    }

    public function paymentHead(){
        return $this->belongsTo(\App\InvoicePaymentHead::class,'payment_head_id','id');
    }

    public function referralCommissionLog(){
        return $this->hasOne(ReferralCommissionLog::class,"payment_id");
    }

    protected static function boot()
    {
        parent::boot();


        // Event when deleting a payment record
        static::deleting(function ($modal) {
            $commissionLog = ReferralCommissionLog::where("payment_id", $modal->id)->first();
            if($commissionLog){
                $commissionLog->delete();
            }
            //also delete referral transaction if exists
            // $referralTransaction = ReferralTransaction::where("payment_id", $modal->id)->first();
            // if($referralTransaction){
            //     $referralTransaction->delete();
            // }
            DB::table("us_customer_account_payment_status_detail")->where("id", $modal->id)->update(["zoho_sync" => 0]);
        });

        // Event when updating a payment record
        static::saved(function ($modal) {
            $changes = $modal->getDirty();
            if(!array_key_exists("zoho_sync", $changes)){
                DB::table("us_customer_account_payment_status_detail")->where("id", $modal->id)->update(["zoho_sync" => 0]);
            }
        });
    }
}
