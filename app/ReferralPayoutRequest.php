<?php

namespace App;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;


class ReferralPayoutRequest extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;
    protected $guarded = [];
    
    public function referral()
    {
        return $this->belongsTo(Referral::class);
    }
}
