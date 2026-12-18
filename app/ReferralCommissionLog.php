<?php

namespace App;

use App\Models\Invoice;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;    
use Illuminate\Database\Eloquent\SoftDeletes;


class ReferralCommissionLog extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $guarded = [];

    public function referral()
    {
        return $this->belongsTo(Referral::class);
    }
    public function payment()
    {
        return $this->belongsTo(UsCustomerAccountPaymentStatusDetail::class);
    }
}
